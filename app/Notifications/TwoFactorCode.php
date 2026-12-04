<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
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
            $this->sendViaBrevoApi($notifiable);

            return [];
        }

        return ['mail'];
    }

    protected function sendViaBrevoApi(object $notifiable): void
    {
        $apiKey = config('services.brevo.key') ?: env('BREVO_API_KEY');
        $minutes = (int) config('shop.security.two_factor_minutes', 10);
        $formattedCode = implode(' ', str_split($this->code, 3));
        $ipLine = $this->ip ? ' (sign-in from IP '.$this->ip.')' : '';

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
            'subject' => 'Your Peko Paw admin sign-in code: '.$this->code,
            'htmlContent' => $html,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Brevo API mail error: '.$response->body());
        }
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