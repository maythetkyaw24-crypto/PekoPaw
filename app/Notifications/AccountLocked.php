<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * v3 – sent to the account owner when 3 wrong passwords locked the account (in-app notice + e-mail).
 * If it was not them, the e-mail tells them to reset the password.
 */
class AccountLocked extends Notification
{
    public function __construct(public int $minutes, public ?string $ip = null) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Peko Paw account was locked')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Someone typed a wrong password for your account '.config('shop.security.max_attempts').' times in a row'
                .($this->ip ? ' (from IP '.$this->ip.')' : '').', so we locked it for '.$this->minutes.' minutes to keep it safe.')
            ->line('If this was you, you can wait, or reset your password now – that unlocks the account straight away.')
            ->action('Reset my password', route('password.request'))
            ->line('If this was NOT you, please reset your password now. Need help? Call '.config('shop.phone').'.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Your account was locked',
            'message' => 'After '.config('shop.security.max_attempts').' wrong passwords your account was locked for '.$this->minutes
                .' minutes. If it was not you, reset your password.',
            'url' => null,
            'ip' => $this->ip,
        ];
    }
}
