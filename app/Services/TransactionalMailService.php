<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TransactionalMailService
{
    public function sendHtml(string $toEmail, ?string $toName, string $subject, string $html, string $plainText): void
    {
        $webhookUrl = config('services.gmail_webhook.url') ?: env('GMAIL_WEBHOOK_URL');
        $secret = config('services.gmail_webhook.secret') ?: env('GMAIL_WEBHOOK_SECRET');

        if (! $webhookUrl || ! $secret) {
            throw new \RuntimeException('Gmail webhook URL or secret is not configured.');
        }

        $response = Http::timeout(20)->post($webhookUrl, [
            'secret' => $secret,
            'to' => $toEmail,
            'subject' => $subject,
            'html' => $html,
            'plainText' => $plainText,
            'fromName' => config('mail.from.name', 'Peko Paw'),
        ]);

        if ($response->failed() || ! ($response->json('ok') ?? false)) {
            throw new \RuntimeException('Gmail webhook error: '.$response->body());
        }
    }
}