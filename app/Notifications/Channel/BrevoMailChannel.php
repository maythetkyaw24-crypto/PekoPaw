<?php

namespace App\Notifications\Channels;

use App\Notifications\TwoFactorCode;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoMailChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notification instanceof TwoFactorCode) {
            return;
        }

        $webhookUrl = config('services.gmail_webhook.url') ?: env('GMAIL_WEBHOOK_URL');
        $secret = config('services.gmail_webhook.secret') ?: env('GMAIL_WEBHOOK_SECRET');

        if (! $webhookUrl || ! $secret) {
            Log::error('2FA Gmail webhook missing configuration', [
                'has_url' => ! empty($webhookUrl),
                'has_secret' => ! empty($secret),
            ]);
            throw new \RuntimeException('Gmail webhook URL or secret is not configured.');
        }

        $minutes = (int) config('shop.security.two_factor_minutes', 10);
        $formattedCode = implode(' ', str_split($notification->code, 3));
        $ipLine = $notification->ip ? ' (sign-in from IP '.$notification->ip.')' : '';

        $subject = 'Your Peko Paw admin sign-in code: '.$notification->code;
        $html = '<p>Hello '.e($notifiable->name).',</p>'
            .'<p>Your sign-in code is:</p>'
            .'<p><strong>'.e($formattedCode).'</strong></p>'
            .'<p>It works once, for '.e((string) $minutes).' minutes'.e($ipLine).'.</p>'
            .'<p>If you did not just sign in, someone knows your password – change it now in Admin → Profile → Security.</p>';

        $plainText = "Hello {$notifiable->name},\n\n"
            ."Your Peko Paw admin sign-in code is: {$formattedCode}\n"
            ."It works once, for {$minutes} minutes{$ipLine}.\n\n"
            ."If you did not just sign in, someone knows your password – change it now in Admin -> Profile -> Security.";

        $response = Http::timeout(25)->post($webhookUrl, [
            'secret' => $secret,
            'to' => $notifiable->email,
            'subject' => $subject,
            'html' => $html,
            'plainText' => $plainText,
            'fromName' => config('mail.from.name', 'Peko Paw'),
        ]);

        if ($response->failed() || ! ($response->json('ok') ?? false)) {
            Log::error('2FA Gmail webhook failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('Gmail webhook mail error: '.$response->body());
        }
    }
}