<?php

namespace App\Notifications;

use App\Notifications\Channels\BrevoMailChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** v3 – the 6-digit sign-in code for an admin account (e-mail only, nothing stored in the notifications table). */
class TwoFactorCode extends Notification
{
    public function __construct(public string $code, public ?string $ip = null) {}

    public function via(object $notifiable): array
    {
        if (config('services.brevo.key') || env('BREVO_API_KEY')) {
            return [BrevoMailChannel::class];
        }

        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('shop.security.two_factor_minutes', 10);

        return (new MailMessage)
            ->subject('Your Peko Paw admin sign-in code: '.$this->code)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your sign-in code is:')
            ->line('**'.implode(' ', str_split($this->code, 3)).'**')
            ->line('It works once, for '.$minutes.' minutes'.($this->ip ? ' (sign-in from IP '.$this->ip.')' : '').'.')
            ->line('If you did not just sign in, someone knows your password – change it now in Admin → Profile → Security.');
    }
}