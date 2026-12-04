<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Rules;
use Illuminate\Http\Request;
use App\Notifications\AccountLocked;
use App\Support\AdminAlerts;
use App\Support\Realtime;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** Screens 01 Sign in (email or phone + password) and 02 Create account. Password reset: PasswordResetController. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        // Email or phone number (phone is compared without spaces and dashes).
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'phone' ? Rules::cleanPhone($data['login']) : strtolower(trim($data['login']));

        $user = User::where($field, $value)->first();
        $max = max(1, (int) config('shop.security.max_attempts', 3));

        // v3 – a locked account is refused before the password is even checked (no guessing while locked),
        // except on a known device (this browser signed in to the account before).
        $knownDevice = $user && $this->isKnownDevice($request, $user);
        if ($user && $user->isLocked() && ! $knownDevice) {
            return $this->lockedResponse($user);
        }

        // v3 2FA: for an admin on a browser that is not remembered, the password is only CHECKED here –
        // the sign-in finishes after the e-mailed code (TwoFactorController).
        $needsCode = $user && $user->needsTwoFactor() && ! TwoFactorController::remembered($request, $user);
        $credentials = ['user_id' => $user?->user_id, 'password' => $data['password']];
        $passwordOk = $user && ($needsCode ? Auth::validate($credentials) : Auth::attempt($credentials, $request->boolean('remember')));

        if (! $passwordOk) {
            if (! $user) {
                return back()->withErrors(['login' => 'Wrong email/phone or password.'])->onlyInput('login');
            }

            // Wrong password: count it; the 3rd one in a row locks the account.
            $attempts = (int) $user->failed_login_attempts + 1;
            if ($attempts >= $max) {
                $minutes = (int) config($user->isAdmin() ? 'shop.security.admin_lock_minutes' : 'shop.security.lock_minutes', 15);
                $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => now()->addMinutes($minutes)])->save();
                $this->notifyLocked($user, $minutes, $request->ip());

                return $knownDevice
                    ? back()->withErrors(['login' => 'Wrong password. The account is now locked on other devices for '.$minutes.' min.'])->onlyInput('login')
                    : $this->lockedResponse($user);
            }
            $user->forceFill(['failed_login_attempts' => $attempts])->save();
            $left = $max - $attempts;

            return back()->withErrors(['login' => 'Wrong email/phone or password. '.$left.' '.($left === 1 ? 'try' : 'tries')
                .' left before the account is locked.'])->onlyInput('login');
        }

        if (! $user->is_active) {
            if (Auth::check()) Auth::logout();
            return back()->withErrors(['login' => 'Your account is deactivated. Please contact Peko Paw.'])->onlyInput('login');
        }

        // Correct password: forget earlier wrong tries (and an old unlock request).
        if ($user->failed_login_attempts || $user->locked_until || $user->unlock_requested_at) {
            $user->clearLock();
            AdminAlerts::forget();
        }

        // v3 2FA: e-mail the 6-digit code; the sign-in finishes on the code page.
        if ($needsCode) {
            return TwoFactorController::start($request, $user, $request->boolean('remember'));
        }

        // v3: remember this browser as a known device (encrypted cookie – it cannot be faked).
        \Illuminate\Support\Facades\Cookie::queue('pp_known', (string) $user->user_id,
            60 * 24 * (int) config('shop.security.known_device_days', 180));

        $request->session()->regenerate();

        if (Auth::user()->isAdmin()) {
            // Admins always land in the admin panel (a remembered customer page is ignored).
            $intended = (string) $request->session()->pull('url.intended', '');
            $adminUrl = url('/admin');

            return redirect($intended === $adminUrl || str_starts_with($intended, $adminUrl.'/') ? $intended : route('admin.dashboard'));
        }

        return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, '.Auth::user()->name.'!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['phone' => Rules::cleanPhone($request->input('phone')), 'email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => array_merge(Rules::phone(), ['unique:users,phone']),
            'password' => Rules::password(),
            'terms' => ['accepted'],
        ], Rules::messages() + [
            'terms.accepted' => 'Please accept the terms to create an account.',
            'phone.unique' => 'This phone number is already registered.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => 'user',
            'is_active' => true,
        ]);
        $user->cart()->create();

        Auth::login($user);
        $request->session()->regenerate();

        // v2.2: back to checkout / the booking the guest started (their guest cart was merged on login).
        return session()->has('url.intended')
            ? redirect()->intended(route('pets.create'))->with('success', 'Welcome to Peko Paw, '.$user->name.'! Your account is ready.')
            : redirect()->route('pets.create')->with('success', 'Welcome to Peko Paw! Add your first pet to start booking.');
    }

    /** Back to the sign-in page with the "account locked" box (how long, reset password, ask admin, phone). */
    private function lockedResponse(User $user)
    {
        return back()->onlyInput('login')->with('locked', [
            'minutes' => $user->lockMinutesLeft(),
            'requested' => $user->unlock_requested_at !== null,
            'admin' => $user->isAdmin(),
        ]);
    }

    /** v3: this browser signed in to this account before (cookie set at a successful sign-in). */
    private function isKnownDevice(Request $request, User $user): bool
    {
        return (string) $request->cookie('pp_known') === (string) $user->user_id;
    }

    /** Tell the owner (in-app + e-mail) and the admin panel. A mail problem never blocks the sign-in page. */
    private function notifyLocked(User $user, int $minutes, ?string $ip): void
    {
        try {
            $user->notify(new AccountLocked($minutes, $ip));
        } catch (\Throwable $e) {
            Log::warning('Account-locked notice could not be sent to user '.$user->user_id.': '.$e->getMessage());
        }
        AdminAlerts::forget();
        Realtime::toAdmins('account.locked', ['user_id' => $user->user_id, 'name' => $user->name, 'admin' => $user->isAdmin()]);
    }

    /**
     * v3 – "Ask Peko Paw to unlock" (from the locked box on the sign-in page). Saves a request the admins see in
     * Users & pets. The answer is the same whether or not the account exists, so it reveals nothing.
     */
    public function requestUnlock(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'phone' ? Rules::cleanPhone($data['login']) : strtolower(trim($data['login']));
        $user = User::where($field, $value)->first();

        if ($user && ! $user->isAdmin() && $user->isLocked() && ! $user->unlock_requested_at) {
            $user->forceFill(['unlock_requested_at' => now(), 'unlock_request_note' => $data['note'] ?? null])->save();
            AdminAlerts::forget();
            Realtime::toAdmins('account.unlock_requested', ['user_id' => $user->user_id, 'name' => $user->name]);
        }

        return back()->onlyInput('login')->with('success',
            'Thank you – if that account is locked, our team will check it and call you on the phone number of the account. '
            .'You can also reset your password to unlock it at once.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }
}
