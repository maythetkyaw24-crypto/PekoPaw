<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    const STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    protected $table = 'payments';
    const UPDATED_AT = null;
    protected $primaryKey = 'payment_id';

    protected $fillable = ['order_id', 'booking_id', 'payment_method', 'payment_method_id', 'amount', 'payment_status', 'transaction_reference', 'gateway_reference', 'gateway_payload', 'receipt_image', 'submitted_at', 'paid_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'submitted_at' => 'datetime',
            'created_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class, 'order_id'); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class, 'booking_id'); }
    public function method(): BelongsTo { return $this->belongsTo(PaymentMethod::class, 'payment_method_id'); }

    /** Customer transferred with a manual method (QR / bank) and is waiting for the admin to verify. */
    public function awaitingVerification(): bool
    {
        return $this->payment_status === 'pending' && $this->submitted_at !== null;
    }

    /** Paid by card through Stripe Checkout (its checkout session ids start with "cs_"). */
    public function isStripe(): bool
    {
        return str_starts_with((string) $this->gateway_reference, 'cs_');
    }

    /** The Stripe payment intent (pi_…) – set once the customer paid. */
    public function stripeIntent(): ?string
    {
        return $this->isStripe() ? ($this->gateway_payload['payment_intent'] ?? $this->gateway_payload['refund']['payment_intent'] ?? null) : null;
    }

    /** Link to this payment in the Stripe Dashboard (test or live, from the secret key in use). */
    public function stripeDashboardUrl(): ?string
    {
        if (! $this->isStripe()) return null;
        $test = ! str_starts_with((string) config('payments.stripe.secret'), 'sk_live_') ? '/test' : '';
        $intent = $this->stripeIntent();

        return 'https://dashboard.stripe.com'.$test.($intent ? '/payments/'.$intent : '/checkout/sessions/'.$this->gateway_reference);
    }

    /** One short line that explains this payment's status, so a "Failed" next to a "Refunded" is not confusing. */
    public function statusNote(): string
    {
        return match (true) {
            $this->payment_status === 'paid' => 'Received'.($this->paid_at ? ' · '.$this->paid_at->format('j M, g:i A') : ''),
            $this->payment_status === 'refunded' => 'Money returned to the customer'
                .(! empty($this->gateway_payload['refund']['at']) ? ' · '.\Illuminate\Support\Carbon::parse($this->gateway_payload['refund']['at'])->format('j M, g:i A') : '')
                .(($this->gateway_payload['refund']['manual'] ?? false) && ! $this->isInstant() ? ' – send it back by hand' : ''),
            $this->payment_status === 'failed' && ($this->gateway_payload['status'] ?? null) === 'cancelled' => 'Attempt cancelled – no money taken',
            $this->payment_status === 'failed' && $this->submitted_at => 'Slip rejected – no money kept',
            $this->payment_status === 'failed' => 'Attempt not completed – no money taken',
            $this->submitted_at !== null => 'Slip sent – waiting for verification',
            default => 'Started, not finished – no money taken yet',
        };
    }

    /** Paid through the online gateway (PekoPay Sandbox / Stripe) – confirmed automatically, no slip. */
    public function isInstant(): bool
    {
        return $this->gateway_reference !== null || $this->method?->type === 'online';
    }

    /** How it was paid: "Instant · Stripe", "Instant · KBZPay" (wallet chosen on the gateway) or "Slip · WavePay". */
    public function channelLabel(): string
    {
        if ($this->isStripe()) return 'Instant · Stripe';
        if ($this->isInstant()) {
            $ch = $this->gateway_payload['channel'] ?? null;
            $names = ['card' => 'Card', 'kbzpay' => 'KBZPay', 'wavepay' => 'WavePay', 'ayapay' => 'AYA Pay'];

            return 'Instant'.($ch ? ' · '.($names[$ch] ?? ucfirst($ch)) : '');
        }

        return 'Slip · '.$this->payment_method;
    }

    /** Business rule: exactly ONE of order_id / booking_id is set (order_id XOR booking_id). */
    protected static function booted(): void
    {
        static::saving(function (Payment $p) {
            if (is_null($p->order_id) === is_null($p->booking_id)) {
                throw new \LogicException('A payment must belong to exactly one order or one booking.');
            }
        });
    }
    public function purpose(): string
    {
        return $this->order_id ? 'Order '.$this->order?->code() : 'Booking '.$this->booking?->code();
    }
}
