<?php

namespace App\Services;

use App\Models\Payment;
use App\Services\Payments\StripeGateway;
use Illuminate\Support\Facades\Log;

/**
 * Marks paid payments as refunded – and, for card payments made through Stripe, really sends the money back
 * through the Stripe Refunds API first.
 *
 *   Stripe payment     → POST /v1/refunds; only when Stripe accepts is the payment marked "refunded".
 *                        If Stripe refuses, a \DomainException is thrown: the caller's DB transaction rolls back,
 *                        so the order / booking stays as it was and the admin sees the reason.
 *   QR / transfer      → marked "refunded"; the admin sends the money back by hand (KBZPay, WavePay, bank).
 */
class RefundService
{
    public function __construct(private StripeGateway $stripe) {}

    /** Refund every PAID payment of an order or a booking (pass its payments() relation). Returns the amount refunded. */
    public function refundPaid($payments): float
    {
        $total = 0.0;
        foreach ($payments->where('payment_status', 'paid')->lockForUpdate()->get() as $payment) {
            $this->refund($payment);
            $total += (float) $payment->amount;
        }

        return $total;
    }

    public function refund(Payment $payment): void
    {
        if ($payment->payment_status !== 'paid') return;

        $payload = (array) $payment->gateway_payload;

        if ($payment->isStripe()) {
            try {
                $refund = $this->stripe->refund($payment);
            } catch (\Throwable $e) {
                report($e);
                throw new \DomainException('Stripe refund failed for '.$payment->purpose().': '
                    .preg_replace('/^Stripe:\s*/', '', $e->getMessage()).' Nothing was changed – try again, or refund it in the Stripe Dashboard first.');
            }
            $payload['refund'] = $refund + ['at' => now()->toIso8601String()];
            Log::info('Stripe refund created', ['payment_id' => $payment->payment_id, 'refund' => $refund]);
        } else {
            $payload['refund'] = ['manual' => true, 'at' => now()->toIso8601String()];
        }

        $payment->update(['payment_status' => 'refunded', 'gateway_payload' => $payload]);
    }
}
