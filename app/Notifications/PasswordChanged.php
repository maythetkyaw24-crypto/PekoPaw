<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** v3 – "Your password was changed" e-mail after every password change, so the owner notices a change they did not make. */
class PasswordChanged extends Notification
{
    public function __construct(public ?string $ip = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Peko Paw password was changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The password of your Peko Paw account was changed on '.now()->format('j M Y, g:i A')
                .($this->ip ? ' (from IP '.$this->ip.')' : '').'.')
            ->line('If this was you, you do not need to do anything.')
            ->line('If this was NOT you, reset your password now and call us on '.config('shop.phone').'.')
            ->action('Reset my password', route('password.request'));
    }
}
