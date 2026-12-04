<?php

namespace App\Services\Payments;

/** A verified answer from a gateway about one checkout. */
final class GatewayResult
{
    const PAID = 'paid';
    const FAILED = 'failed';         // declined (wrong card, not enough balance …)
    const CANCELLED = 'cancelled';   // the customer pressed Cancel or the checkout expired
    const PENDING = 'pending';       // not finished yet

    public function __construct(
        public readonly int $paymentId,        // our payments.payment_id (sent to the gateway as merchant_order_id)
        public readonly string $reference,     // the gateway's checkout / transaction ID
        public readonly string $amount,        // e.g. "15000.00"
        public readonly string $currency,
        public readonly string $status,
        public readonly ?string $channel = null,   // card / kbzpay / wavepay / ayapay
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {}
}
