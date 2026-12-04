<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Services\Payments\Sandbox\PekoPaySandboxServer;
use Illuminate\Http\Request;

/**
 * Our (the merchant's) side of PekoPay Sandbox. This is the class you would copy to connect a real gateway:
 * build a signed request → get a checkout URL → verify signed webhooks / status replies.
 */
class PekoPaySandboxGateway implements PaymentGateway
{
    public function __construct(private PekoPaySandboxServer $server) {}

    public function createCheckout(Payment $payment): string
    {
        $request = [
            'merchant_id' => config('payments.pekopay.merchant_id'),
            'merchant_order_id' => (string) $payment->payment_id,
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => config('payments.currency', 'MMK'),
            'description' => config('shop.brand').' – '.$payment->purpose(),
            'callback_url' => route('payments.webhook', 'pekopay'),
            'return_url' => route('pay.return', $payment),
            'timestamp' => now()->timestamp,
        ];
        $request['signature'] = Signature::sign($request, $this->secret());

        // Real gateway: Http::post('https://api.gateway.com/checkouts', $request)->json()
        $reply = $this->server->createCheckout($request);

        $payment->update(['gateway_reference' => $reply['reference']]);

        return $reply['checkout_url'];
    }

    public function parseWebhook(Request $request): GatewayResult
    {
        $data = $request->isJson() ? $request->json()->all() : $request->all();

        if (! Signature::verify($data, $this->secret()) || ($data['merchant_id'] ?? null) !== config('payments.pekopay.merchant_id')) {
            throw new InvalidSignatureException('Webhook signature is not valid.');
        }
        if (abs(now()->timestamp - (int) ($data['timestamp'] ?? 0)) > (int) config('payments.pekopay.webhook_tolerance_seconds', 600)) {
            throw new InvalidSignatureException('Webhook is too old (possible replay).');
        }

        return $this->toResult($data);
    }

    public function queryStatus(Payment $payment): ?GatewayResult
    {
        if (! $payment->gateway_reference) return null;

        // Real gateway: Http::get("https://api.gateway.com/checkouts/{$ref}")->json()
        $data = $this->server->query($payment->gateway_reference);
        if (! $data || ! Signature::verify($data, $this->secret())) return null;

        return $this->toResult($data);
    }

    public function cancelCheckout(Payment $payment): void
    {
        if ($payment->gateway_reference) {
            $this->server->finish($payment->gateway_reference, 'cancelled', null, 'Cancelled by customer');
        }
    }

    private function toResult(array $data): GatewayResult
    {
        return new GatewayResult(
            paymentId: (int) ($data['merchant_order_id'] ?? 0),
            reference: (string) ($data['reference'] ?? ''),
            amount: (string) ($data['amount'] ?? '0'),
            currency: (string) ($data['currency'] ?? ''),
            status: in_array($data['status'] ?? null, [GatewayResult::PAID, GatewayResult::FAILED, GatewayResult::CANCELLED], true) ? $data['status'] : GatewayResult::PENDING,
            channel: ($data['channel'] ?? '') ?: null,
            message: ($data['message'] ?? '') ?: null,
            raw: $data,
        );
    }

    private function secret(): string
    {
        return (string) config('payments.pekopay.secret');
    }
}
