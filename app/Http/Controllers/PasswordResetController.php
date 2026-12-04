<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ResetPasswordCode;
use App\Support\Rules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Laravel's built-in password reset (password broker):
 *   1. Forgot password → enter email → a signed reset link is emailed (token stored hashed in password_reset_tokens, valid 60 min).
 *   2. Reset link → choose a new strong password → token checked & deleted → sign in.
 * With MAIL_MAILER=log the email (and link) is written to storage/logs/laravel.log.
 * v3: the e-mail also has a 6-digit code. Typing the code on the site (15 min, 5 tries, stored hashed) opens the same
 *     "choose a new password" page as the button – handy when the e-mail is read on another device.
 */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);

        $email = strtolower(trim($request->input('email')));
        $status = $this->sendLinkAndCode($email, true);

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => 'Please wait a minute before asking for another link.']);
        }
        if ($status === 'mail_failed') {
            return back()->withInput()->withErrors(['email' => 'We could not send the e-mail right now. Please try again later.']);
        }

        // v3: go to the "enter the code" page. Same answer whether or not the email exists (no account enumeration).
        $request->session()->put('reset_email', $email);
        $request->session()->put('reset_tries', 0);

        return redirect()->route('password.code')->with('status', 'If an account uses that email, we sent a reset button and a 6-digit code to it.');
    }

    /** v3 – "Enter the code" page (after Forgot password). */
    public function code(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-code', ['email' => $this->mask($email)]);
    }

    /** v3 – Right code → the normal "choose a new password" page (a fresh one-time token, the e-mailed button stops working). */
    public function verifyCode(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Please enter your e-mail again.']);
        }

        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code from your e-mail.',
            'code.digits' => 'The code has 6 numbers.',
        ]);

        $user = User::where('email', $email)->first();
        $valid = $user && $user->reset_code && $user->reset_code_expires_at && $user->reset_code_expires_at->isFuture()
            && Hash::check($request->input('code'), $user->reset_code);

        if ($valid) {
            $user->clearResetCode();
            $request->session()->forget(['reset_email', 'reset_tries']);

            return redirect()->route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
        }

        // Wrong or expired code (an unknown e-mail behaves the same, so nothing is revealed).
        $max = (int) config('shop.security.reset_code_max_attempts', 5);
        if ($user) {
            $tries = (int) $user->reset_code_attempts + 1;
            $user->forceFill(['reset_code_attempts' => $tries])->save();
        } else {
            $tries = (int) $request->session()->get('reset_tries', 0) + 1;
            $request->session()->put('reset_tries', $tries);
        }
        if ($tries >= $max) {
            $user?->clearResetCode();
            $request->session()->forget(['reset_email', 'reset_tries']);

            return redirect()->route('password.request')->withErrors(['email' => 'Too many wrong codes. Please ask for a new code.']);
        }
        $left = $max - $tries;

        return back()->withErrors(['code' => 'Wrong or expired code. '.$left.' '.($left === 1 ? 'try' : 'tries').' left.']);
    }

    /** v3 – "Send a new code" (also sends a new button; at most once a minute). */
    public function resendCode(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $status = $this->sendLinkAndCode($email, true);
        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['code' => 'Please wait a minute before asking for a new code.']);
        }
        if ($status === 'mail_failed') {
            return back()->withErrors(['code' => 'We could not send the e-mail right now. Please try again later.']);
        }
        $request->session()->put('reset_tries', 0);

        return back()->with('status', 'If an account uses that email, we sent a new button and code.');
    }

    /** v3 – one e-mail with the reset button and (optionally) a 6-digit code. Returns a Password::* status or 'mail_failed'. */
    private function sendLinkAndCode(string $email, bool $withCode): string
    {
        return Password::sendResetLink(['email' => $email], function (User $user, string $token) use ($withCode) {
            try {
                $user->notify(new ResetPasswordCode($token, $withCode ? $user->newResetCode() : null));
            } catch (\Throwable $e) {
                Log::error('Password reset e-mail failed for user '.$user->user_id.': '.$e->getMessage());

                return 'mail_failed';
            }

            return null;   // → Password::RESET_LINK_SENT
        });
    }

    /**
     * v2.2 – Profile → Change password → "Forgot password?": the signed-in customer does not know the current
     * password, so a reset link is e-mailed to THEIR account address (no address can be typed in, nothing about
     * other accounts is revealed). Same broker as above: hashed token, valid 60 minutes, deleted after use.
     */
    public function emailSignedIn(Request $request)
    {
        $user = $request->user();
        $status = $this->sendLinkAndCode($user->email, false);   // v3: same e-mail design, button only (already signed in)

        if ($status === Password::RESET_THROTTLED) {
            return redirect(route('profile').'#password')->with('pw_error', 'A reset link was sent less than a minute ago. Please check your inbox (and spam folder) or try again shortly.');
        }
        if ($status !== Password::RESET_LINK_SENT) {
            return redirect(route('profile').'#password')->with('pw_error', 'We could not send the reset e-mail right now. Please try again later.');
        }

        return redirect(route('profile').'#password')->with('pw_status',
            'We sent a password reset link to '.$this->mask($user->email).'. It works once and expires in 60 minutes.');
    }

    /** s***@gmail.com – shows which inbox to check without printing the full address. */
    private function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 1).str_repeat('*', max(2, mb_strlen($name) - 1)).'@'.$domain;
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => Rules::password(),
        ], Rules::messages());

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                // v3: a new password also unlocks an account locked by wrong passwords.
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60),
                    'failed_login_attempts' => 0, 'locked_until' => null,
                    'unlock_requested_at' => null, 'unlock_request_note' => null,
                    'reset_code' => null, 'reset_code_expires_at' => null, 'reset_code_attempts' => 0])->save();
                \App\Support\AdminAlerts::forget();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => $status === Password::INVALID_USER
                    ? 'This reset link is invalid or has expired. Please ask for a new one.'
                    : 'This reset link is invalid, was already used or has expired. Please ask for a new one.']);
        }

        // Signed in as the same person (reset started from Profile): stay signed in with a fresh session.
        $current = $request->user();
        if ($current && strcasecmp($current->email, (string) $request->input('email')) === 0) {
            $request->session()->regenerate();

            return redirect(route('profile').'#password')->with('pw_status', 'Your password was changed. Use the new password next time you sign in.');
        }
        if ($current) {   // signed in as someone else – sign out before the other account is used
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('success', 'Your password was changed. Please sign in with the new password.');
    }
}
