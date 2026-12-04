<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * v3 – Forgot password e-mail: a "Reset password" button (phone users tap it) AND a 6-digit code
 * (for people who reset on a computer but read the e-mail on their phone). Either one works.
 * From Profile → "Forgot password?" (already signed in) only the button is sent.
 */
class ResetPasswordCode extends Notification
{
    public function __construct(public string $token, public ?string $code = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $linkMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire', 60);

        $mail = (new MailMessage)
            ->subject('Reset your Peko Paw password')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('We got a request to reset the password of your Peko Paw account.')
            ->action('Reset password', $url);

        if ($this->code) {
            $mail->line('Or enter this code on the Peko Paw website:')
                ->line('**'.implode(' ', str_split($this->code, 3)).'**')
                ->line('The button works for '.$linkMinutes.' minutes, the code for '.config('shop.security.reset_code_minutes', 15).' minutes. Each works once.');
        } else {
            $mail->line('The button works for '.$linkMinutes.' minutes, once.');
        }

        return $mail->line('If you did not ask for this, you can ignore this e-mail – your password stays the same.');
    }
}
