<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout (hosted payment page) – a real third-party payment API.
 * Talks to Stripe's REST API directly with Laravel's HTTP client, so no extra Composer package is needed.
 *
 *   createCheckout() → POST /v1/checkout/sessions          → customer goes to checkout.stripe.com
 *   parseWebhook()   → POST /payments/webhook/stripe        (Stripe-Signature header, HMAC-SHA256)
 *   queryStatus()    → GET  /v1/checkout/sessions/{id}      (used on the return page, works without webhooks)
 *   cancelCheckout() → POST /v1/checkout/sessions/{id}/expire (customer pressed "back" on Stripe's page)
 *
 * .env:  PAYMENT_DRIVER=stripe  STRIPE_SECRET=sk_test_…  STRIPE_WEBHOOK_SECRET=whsec_…
 * Test card: 4242 4242 4242 4242 · any future date · any CVC. Docs: https://docs.stripe.com/testing
 */
class StripeGateway implements PaymentGateway
{
    const API = 'https://api.stripe.com/v1';

    private bool $cancelledByCustomer = false;

    public function createCheckout(Payment $payment): string
    {
        $return = route('pay.return', $payment);
        $session = $this->api()->asForm()
            ->withHeaders(['Idempotency-Key' => 'pekopaw-payment-'.$payment->payment_id.'-'.now()->timestamp])
            ->post($this->base().'/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => (string) $payment->payment_id,
                'metadata' => ['payment_id' => (string) $payment->payment_id],
                'payment_intent_data' => ['metadata' => ['payment_id' => (string) $payment->payment_id]],
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($this->currency()),
                        'unit_amount' => $this->toMinorUnits($payment->amount),
                        'product_data' => ['name' => config('shop.brand').' – '.$payment->purpose()],
                    ],
                ]],
                // {CHECKOUT_SESSION_ID} is filled in by Stripe – it must stay literal.
                'success_url' => $return.'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $return.'?cancelled=1',
                'expires_at' => now()->addMinutes(max(30, (int) config('payments.stripe.checkout_minutes', 30)))->timestamp,
            ]);

        if ($session->failed()) {
            Log::error('Stripe checkout session failed', ['payment_id' => $payment->payment_id, 'status' => $session->status(), 'error' => $session->json('error')]);
            throw new \RuntimeException('Stripe: '.($session->json('error.message') ?? 'could not create the checkout session'));
        }

        $payment->update(['gateway_reference' => $session->json('id')]);

        return $session->json('url');
    }

    public function parseWebhook(Request $request): GatewayResult
    {
        $payload = $request->getContent();
        $this->verifySignature($payload, (string) $request->header('Stripe-Signature'));

        $event = json_decode($payload, true) ?: [];
        $session = $event['data']['object'] ?? [];
        if (($session['object'] ?? null) !== 'checkout.session') {
            // Another event type (e.g. payment_intent.*): verified, but nothing for us to do.
            return new GatewayResult(0, '', '0', '', GatewayResult::PENDING, raw: ['type' => $event['type'] ?? null]);
        }

        $status = match ($event['type'] ?? '') {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => ($session['payment_status'] ?? '') === 'paid' ? GatewayResult::PAID : GatewayResult::PENDING,
            'checkout.session.async_payment_failed' => GatewayResult::FAILED,
            'checkout.session.expired' => GatewayResult::CANCELLED,
            default => GatewayResult::PENDING,
        };

        return $this->toResult($session, $status, $event['type'] ?? null);
    }

    public function queryStatus(Payment $payment): ?GatewayResult
    {
        if (! $payment->gateway_reference) return null;

        $res = $this->api()->get($this->base().'/checkout/sessions/'.urlencode($payment->gateway_reference));
        if ($res->failed()) {
            Log::warning('Stripe session lookup failed', ['payment_id' => $payment->payment_id, 'error' => $res->json('error')]);

            return null;
        }
        $session = $res->json();
        $status = match (true) {
            ($session['payment_status'] ?? '') === 'paid' => GatewayResult::PAID,
            ($session['status'] ?? '') === 'expired' => GatewayResult::CANCELLED,
            default => GatewayResult::PENDING,
        };

        return $this->toResult($session, $status, 'query');
    }

    public function cancelCheckout(Payment $payment): void
    {
        if (! $payment->gateway_reference) return;
        $this->cancelledByCustomer = true;
        // Only an open session can be expired; a paid one answers an error, which is fine to ignore.
        $this->api()->post($this->base().'/checkout/sessions/'.urlencode($payment->gateway_reference).'/expire');
    }

    /**
     * Give the money back for a paid Stripe payment (full amount) – POST /v1/refunds.
     * The Idempotency-Key makes a retry (e.g. after a database error) return the SAME refund instead of a second one.
     * Returns the refund object (id re_…, status succeeded | pending …). Throws when Stripe refuses.
     */
    public function refund(Payment $payment): array
    {
        $intent = $payment->gateway_payload['payment_intent'] ?? null;
        if (! $intent && $payment->gateway_reference) {
            $session = $this->api()->get($this->base().'/checkout/sessions/'.urlencode($payment->gateway_reference));
            $intent = $session->successful() ? $session->json('payment_intent') : null;
        }
        if (! $intent) {
            throw new \RuntimeException('Stripe: no payment found to refund for this checkout.');
        }

        $res = $this->api()->asForm()
            ->withHeaders(['Idempotency-Key' => 'pekopaw-refund-'.$payment->payment_id])
            ->post($this->base().'/refunds', [
                'payment_intent' => $intent,
                'metadata' => ['payment_id' => (string) $payment->payment_id],
            ]);

        if ($res->failed()) {
            // Already refunded at Stripe (e.g. from the Stripe Dashboard) → treat as done.
            if ($res->json('error.code') === 'charge_already_refunded') {
                return ['id' => null, 'status' => 'succeeded', 'payment_intent' => $intent, 'note' => 'Already refunded at Stripe'];
            }
            Log::error('Stripe refund failed', ['payment_id' => $payment->payment_id, 'status' => $res->status(), 'error' => $res->json('error')]);
            throw new \RuntimeException('Stripe: '.($res->json('error.message') ?? 'the refund could not be created'));
        }

        return ['id' => $res->json('id'), 'status' => $res->json('status'), 'payment_intent' => $intent];
    }

    // ----------------------------------------------------------------

    /** Stripe's scheme: header "t=<unix>,v1=<hex>[,v1=…]", signature = HMAC-SHA256("<t>.<raw body>", whsec_…). */
    public function verifySignature(string $payload, string $header): void
    {
        $secret = (string) config('payments.stripe.webhook_secret');
        if ($secret === '') {
            throw new InvalidSignatureException('STRIPE_WEBHOOK_SECRET is not set.');
        }
        $t = null;
        $given = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') $t = $v;
            if ($k === 'v1') $given[] = $v;
        }
        if (! $t || ! ctype_digit($t) || ! $given) {
            throw new InvalidSignatureException('Stripe-Signature header is missing or malformed.');
        }
        if (abs(now()->timestamp - (int) $t) > (int) config('payments.stripe.webhook_tolerance_seconds', 300)) {
            throw new InvalidSignatureException('Stripe webhook is too old (possible replay).');
        }
        $expected = hash_hmac('sha256', $t.'.'.$payload, $secret);
        foreach ($given as $sig) {
            if (hash_equals($expected, $sig)) return;
        }
        throw new InvalidSignatureException('Stripe webhook signature is not valid.');
    }

    private function toResult(array $session, string $status, ?string $source): GatewayResult
    {
        $cancelMsg = $this->cancelledByCustomer ? 'Cancelled by customer' : 'Checkout expired';

        return new GatewayResult(
            paymentId: (int) ($session['client_reference_id'] ?? $session['metadata']['payment_id'] ?? 0),
            reference: (string) ($session['id'] ?? ''),
            amount: $this->fromMinorUnits((int) ($session['amount_total'] ?? 0)),
            currency: strtoupper((string) ($session['currency'] ?? '')),
            status: $status,
            channel: 'stripe',
            message: $status === GatewayResult::CANCELLED ? $cancelMsg : ($status === GatewayResult::FAILED ? 'Payment failed at Stripe' : null),
            raw: [
                'source' => $source, 'id' => $session['id'] ?? null, 'status' => $status,
                'stripe_status' => $session['status'] ?? null, 'payment_status' => $session['payment_status'] ?? null,
                'payment_intent' => $session['payment_intent'] ?? null, 'amount_total' => $session['amount_total'] ?? null,
                'currency' => $session['currency'] ?? null,
                'message' => $status === GatewayResult::CANCELLED ? $cancelMsg : null,
            ],
        );
    }

    private function api()
    {
        $key = (string) config('payments.stripe.secret');
        if ($key === '') {
            throw new \RuntimeException('Stripe: STRIPE_SECRET is not set in .env.');
        }
        if (str_starts_with($key, 'sk_live_') && ! app()->environment('production')) {
            throw new \RuntimeException('Stripe: a LIVE key is set outside production. Use a sk_test_ key for the demo.');
        }

        return Http::withToken($key)->acceptJson()->timeout(20)->retry(2, 300, throw: false);
    }

    /** https://api.stripe.com/v1 – overridable (STRIPE_API_BASE) to point at stripe-mock or a test double. */
    private function base(): string
    {
        return rtrim((string) config('payments.stripe.api_base', self::API), '/');
    }

    private function currency(): string
    {
        return (string) config('payments.currency', 'MMK');
    }

    /** MMK is a two-decimal currency at Stripe: 15,000 Ks → 1500000. Zero-decimal ones (JPY, KRW …) are sent as is. */
    private function toMinorUnits($amount): int
    {
        return in_array(strtoupper($this->currency()), self::ZERO_DECIMAL, true) ? (int) round((float) $amount) : (int) round((float) $amount * 100);
    }

    private function fromMinorUnits(int $minor): string
    {
        $value = in_array(strtoupper($this->currency()), self::ZERO_DECIMAL, true) ? $minor : $minor / 100;

        return number_format($value, 2, '.', '');
    }

    const ZERO_DECIMAL = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];
}
