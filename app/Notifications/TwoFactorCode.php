<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

/** v3 – the 6-digit sign-in code for an admin account (e-mail only, nothing stored in the notifications table). */
class TwoFactorCode extends Notification
{
    public function __construct(public string $code, public ?string $ip = null) {}

    public function via(object $notifiable): array
    {
        if (config('services.brevo.key') || env('BREVO_API_KEY')) {
            return [new class {
                public function send(object $notifiable, Notification $notification): void
                {
                    if (! $notification instanceof TwoFactorCode) {
                        return;
                    }

                    $apiKey = config('services.brevo.key') ?: env('BREVO_API_KEY');
                    $minutes = (int) config('shop.security.two_factor_minutes', 10);
                    $formattedCode = implode(' ', str_split($notification->code, 3));
                    $ipLine = $notification->ip ? ' (sign-in from IP '.$notification->ip.')' : '';

                    $subject = 'Your Peko Paw admin sign-in code: '.$notification->code;
                    $html = '<p>Hello '.e($notifiable->name).',</p>'
                        .'<p>Your sign-in code is:</p>'
                        .'<p><strong>'.e($formattedCode).'</strong></p>'
                        .'<p>It works once, for '.e((string) $minutes).' minutes'.e($ipLine).'.</p>'
                        .'<p>If you did not just sign in, someone knows your password – change it now in Admin → Profile → Security.</p>';

                    $response = Http::withHeaders([
                        'api-key' => $apiKey,
                        'accept' => 'application/json',
                    ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', [
                        'sender' => [
                            'name' => config('mail.from.name', 'Peko Paw'),
                            'email' => config('mail.from.address', 'choubraxy52@gmail.com'),
                        ],
                        'to' => [
                            [
                                'email' => $notifiable->email,
                                'name' => $notifiable->name ?? '',
                            ],
                        ],
                        'subject' => $subject,
                        'htmlContent' => $html,
                    ]);

                    if ($response->failed()) {
                        throw new \RuntimeException('Brevo API mail error: '.$response->body());
                    }
                }
            }];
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