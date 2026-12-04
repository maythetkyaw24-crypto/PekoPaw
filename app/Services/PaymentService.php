<?php

namespace App\Services;

use App\Models\Payment;
use App\Services\Payments\GatewayResult;
use App\Support\Realtime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ONE place that turns a payment into "paid" or "failed" and updates its order / booking.
 * Used by: the online gateway (webhook + return page), the old mock gateway and Admin → Payments (approve).
 *
 * Safe to call twice for the same payment (gateways often send the same webhook more than once):
 * the payment row is locked and a payment that is already paid is left alone ("idempotent").
 */
class PaymentService
{
    /**
     * @param  bool  $fromGateway  money really moved at the gateway, so a payment that was closed as "failed"
     *                             (customer opened another method meanwhile) is still recorded as paid.
     * @return bool  true when this call marked it paid, false when nothing changed
     */
    public function markPaid(Payment $payment, ?int $actorId, string $note, array $attributes = [], bool $fromGateway = false): bool
    {
        return DB::transaction(function () use ($payment, $actorId, $note, $attributes, $fromGateway) {
            $locked = Payment::whereKey($payment->payment_id)->lockForUpdate()->first();
            if (! $locked || $locked->payment_status === 'paid' || $locked->payment_status === 'refunded') return false;
            if ($locked->payment_status === 'failed' && ! $fromGateway) return false;

            $locked->update(['payment_status' => 'paid', 'paid_at' => now()] + $attributes);
            $payment->setRawAttributes($locked->getAttributes(), true);

            if ($order = $locked->order) {
                if ($order->payment_status === 'paid' || $order->order_status === 'cancelled') {
                    // Paid twice, or paid after the order was cancelled → money must go back to the customer.
                    $order->statusHistory()->create(['status' => $order->order_status, 'changed_by' => $actorId,
                        'note' => 'Extra payment '.ks($locked->amount).' received ('.$locked->payment_method.', ref '.$locked->transaction_reference.') – REFUND NEEDED']);
                    $this->alertAdmins('Refund needed – order '.$order->code(), 'An extra '.ks($locked->amount).' payment arrived for this order.', route('admin.orders.show', $order, false));
                } else {
                    $order->update(['payment_status' => 'paid']);
                    if ($order->order_status === 'pending') {
                        $order->moveTo('confirmed', $actorId, $note);
                    }
                    app(OrderWorkflow::class)->afterPaid($order);   // v2.3 automation: starts Processing when enabled
                }
            }

            if ($booking = $locked->booking) {
                if ($booking->booking_status === 'cancelled') {
                    // The 30-minute hold ran out while the customer was paying.
                    $booking->statusHistory()->create(['status' => 'cancelled', 'changed_by' => $actorId,
                        'note' => 'Deposit '.ks($locked->amount).' arrived after the booking was released ('.$locked->payment_method.', ref '.$locked->transaction_reference.') – REFUND NEEDED']);
                    $this->alertAdmins('Refund needed – booking '.$booking->code(), 'The deposit arrived after the booking was released.', route('admin.bookings.show', $booking, false));
                } else {
                    $booking->statusHistory()->create(['status' => $booking->booking_status, 'changed_by' => $actorId, 'note' => $note]);
                }
            }

            return true;
        });
    }

    /** Declined or cancelled at the gateway. Only a pending payment changes. */
    public function markFailed(Payment $payment, bool $cancelled, array $attributes = []): bool
    {
        return DB::transaction(function () use ($payment, $cancelled, $attributes) {
            $locked = Payment::whereKey($payment->payment_id)->lockForUpdate()->first();
            if (! $locked || $locked->payment_status !== 'pending') return false;

            $locked->update(['payment_status' => 'failed'] + $attributes);
            $payment->setRawAttributes($locked->getAttributes(), true);
            if ($locked->order && $locked->order->payment_status !== 'paid') {
                $locked->order->update(['payment_status' => $cancelled ? 'unpaid' : 'failed']);
            }

            return true;
        });
    }

    /**
     * Apply a VERIFIED gateway answer (webhook or status query) to our payment.
     * Returns: paid | failed | cancelled | pending | ignored | mismatch
     */
    public function applyGatewayResult(Payment $payment, GatewayResult $result): string
    {
        if ($result->paymentId !== (int) $payment->payment_id || $result->reference !== (string) $payment->gateway_reference) {
            Log::warning('Gateway result does not match the payment', ['payment_id' => $payment->payment_id, 'result' => $result->raw]);

            return 'mismatch';
        }

        $extra = ['gateway_payload' => $result->raw];

        if ($result->status === GatewayResult::PAID) {
            $sameAmount = round((float) $result->amount, 2) === round((float) $payment->amount, 2);
            $sameCurrency = $result->currency === config('payments.currency', 'MMK');
            if (! $sameAmount || ! $sameCurrency) {
                Log::error('Gateway paid amount differs from the payment', ['payment_id' => $payment->payment_id, 'expected' => $payment->amount, 'result' => $result->raw]);
                $this->alertAdmins('Payment amount mismatch – '.$payment->purpose(), 'Gateway says '.$result->amount.' '.$result->currency.', expected '.ks($payment->amount).'. Check it before delivering.', route('admin.payments.index', ['status' => 'all'], false));

                return 'mismatch';
            }

            $channel = $result->channel ? strtoupper($result->channel) : 'online';
            $note = $payment->order_id
                ? 'Paid in full with '.$payment->payment_method.' ('.$channel.', ref '.$result->reference.') – ready to pack'
                : '30% deposit '.ks($payment->amount).' paid with '.$payment->payment_method.' ('.$channel.', ref '.$result->reference.') – waiting for confirmation';

            return $this->markPaid($payment, null, $note, $extra + ['transaction_reference' => $result->reference], true) ? 'paid' : 'ignored';
        }

        if (in_array($result->status, [GatewayResult::FAILED, GatewayResult::CANCELLED], true)) {
            return $this->markFailed($payment, $result->status === GatewayResult::CANCELLED, $extra) ? $result->status : 'ignored';
        }

        return 'pending';
    }

    private function alertAdmins(string $title, string $message, string $url): void
    {
        Log::warning($title.': '.$message);
        Realtime::toAdmins('payment.problem', ['title' => $title, 'message' => $message, 'url' => $url]);
    }
}
