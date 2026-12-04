<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\TwoFactorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * v3 – Two-step sign-in (2FA) for admin accounts.
 *   Sign in with the right password → (admin, browser not remembered) → a 6-digit code is e-mailed →
 *   enter the code → signed in. The code is stored hashed, works once for 10 minutes, 5 wrong tries cancel it.
 *   "Remember this device" skips the code on that browser for 30 days (until the password changes).
 * Nobody is signed in while the code is pending – only the user id waits in the session.
 */
class TwoFactorController extends Controller
{
    /** Called by AuthController after the right password: send a code and go to the code page. */
    public static function start(Request $request, User $user, bool $remember)
    {
        $request->session()->put('2fa', ['user_id' => $user->user_id, 'remember' => $remember]);

        if (! self::send($request, $user)) {
            $request->session()->forget('2fa');
            $user->clearTwoFactorCode();

            return back()->onlyInput('login')->withErrors(['login' => 'We could not e-mail your sign-in code. Please check the mail settings, or try again shortly.']);
        }

        return redirect()->route('two-factor.show');
    }

    /** "Remember this device" cookie is valid for this account (encrypted; tied to the current password). */
    public static function remembered(Request $request, User $user): bool
    {
        return hash_equals(self::deviceToken($user), (string) $request->cookie('pp_2fa'));
    }

    public function show(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Please sign in again.']);
        }

        return view('auth.two-factor', ['email' => self::mask($user->email)]);
    }

    public function verify(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Please sign in again.']);
        }

        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code from your e-mail.',
            'code.digits' => 'The code has 6 numbers.',
        ]);

        $max = (int) config('shop.security.two_factor_max_attempts', 5);

        if (! $user->two_factor_code || ! $user->two_factor_expires_at || $user->two_factor_expires_at->isPast()) {
            return back()->withErrors(['code' => 'This code has expired. Press “Send a new code”.']);
        }

        if (! Hash::check($request->input('code'), $user->two_factor_code)) {
            $tries = (int) $user->two_factor_attempts + 1;
            if ($tries >= $max) {
                $user->clearTwoFactorCode();
                $request->session()->forget('2fa');

                return redirect()->route('login')->withErrors(['login' => 'Too many wrong codes. Please sign in again.']);
            }
            $user->forceFill(['two_factor_attempts' => $tries])->save();
            $left = $max - $tries;

            return back()->withErrors(['code' => 'Wrong code. '.$left.' '.($left === 1 ? 'try' : 'tries').' left.']);
        }

        if (! $user->is_active) {
            $user->clearTwoFactorCode();
            $request->session()->forget('2fa');

            return redirect()->route('login')->withErrors(['login' => 'Your account is deactivated. Please contact Peko Paw.']);
        }

        // Right code → sign in now.
        $remember = (bool) ($request->session()->get('2fa.remember'));
        $user->clearTwoFactorCode();
        $request->session()->forget('2fa');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Same "known device" cookie as a normal sign-in (lets this browser sign in while the account is locked).
        Cookie::queue('pp_known', (string) $user->user_id, 60 * 24 * (int) config('shop.security.known_device_days', 180));
        if ($request->boolean('remember_device')) {
            Cookie::queue('pp_2fa', self::deviceToken($user), 60 * 24 * (int) config('shop.security.two_factor_remember_days', 30));
        }

        $intended = (string) $request->session()->pull('url.intended', '');
        $adminUrl = url('/admin');

        return redirect($intended === $adminUrl || str_starts_with($intended, $adminUrl.'/') ? $intended : route('admin.dashboard'));
    }

    public function resend(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Please sign in again.']);
        }

        $wait = (int) config('shop.security.two_factor_resend_seconds', 60);
        if ($user->two_factor_sent_at && $user->two_factor_sent_at->diffInSeconds(now(), true) < $wait) {
            $left = $wait - (int) $user->two_factor_sent_at->diffInSeconds(now(), true);

            return back()->withErrors(['code' => 'Please wait '.$left.' seconds before asking for a new code.']);
        }

        if (! self::send($request, $user)) {
            return back()->withErrors(['code' => 'We could not e-mail a new code. Please try again shortly.']);
        }

        return back()->with('success', 'A new code was sent to '.self::mask($user->email).'.');
    }

    public function cancel(Request $request)
    {
        if ($user = $this->pendingUser($request)) {
            $user->clearTwoFactorCode();
        }
        $request->session()->forget('2fa');

        return redirect()->route('login');
    }

    // ---- helpers ----

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('2fa.user_id');

        return $id ? User::find($id) : null;
    }

    private static function send(Request $request, User $user): bool
    {
        $code = $user->newTwoFactorCode();
        try {
            $user->notify(new TwoFactorCode($code, $request->ip()));

            return true;
        } catch (\Throwable $e) {
            Log::error('2FA code e-mail failed for user '.$user->user_id.': '.$e->getMessage());

            return false;
        }
    }

    /** Changes when the password changes, so a new password forgets every remembered device. */
    private static function deviceToken(User $user): string
    {
        return $user->user_id.'|'.hash_hmac('sha256', $user->user_id.'|'.$user->password, (string) config('app.key'));
    }

    private static function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 1).str_repeat('*', max(2, mb_strlen($name) - 1)).'@'.$domain;
    }
}
