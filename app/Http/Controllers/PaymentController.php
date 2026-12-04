<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Screen 11 – Payment page (shared by product orders and 30% booking deposits).
 *  • "Scan QR / transfer" methods (KBZPay, WavePay, Bank Transfer …): the method's QR code and account are shown,
 *    the customer pays in their own app and submits the Slip ID and the slip image (both required, v3) → the admin verifies
 *    it in Admin → Payments.
 *  • "Online" methods (PekoPay Online, Visa): sent to the payment gateway's hosted page (PekoPay Sandbox, free demo –
 *    see config/payments.php). The order is marked paid only by a signed gateway webhook / status reply.
 *    PAYMENT_DRIVER=mock brings back the old one-click mock page (success / failure / cancel).
 * Flowchart: Mock Payment Gateway → Payment successful? No → back to the gateway, Yes → receipt / booking token.
 * No real money is moved and no card or wallet numbers are stored.
 */
class PaymentController extends Controller
{
    public function gateway(Request $request, Payment $payment, PaymentGateway $gateway)
    {
        $this->authorizePayment($request, $payment);

        if ($payment->payment_status === 'paid') {
            return $this->afterSuccess($payment);
        }
        if ($payment->payment_status !== 'pending') {
            return redirect()->route('history')->with('error', 'This payment is closed. Please start a new payment.');
        }

        // Online methods → the payment gateway's hosted page (PekoPay Sandbox by default, see config/payments.php).
        $payment->load('order', 'booking', 'method');
        if ($payment->method && ! $payment->method->isManual() && config('payments.driver') !== 'mock') {
            if ($payment->booking && $payment->booking->booking_status === 'cancelled') {
                $payment->update(['payment_status' => 'failed']);

                return redirect()->route('account.bookings.show', $payment->booking_id)
                    ->with('error', 'This booking was released because the deposit was not paid in time. Please book again.');
            }
            try {
                return redirect()->away($gateway->createCheckout($payment));
            } catch (\Throwable $e) {
                report($e);
                // While developing (APP_DEBUG=true) show the real reason, e.g. a missing key or an SSL problem.
                $why = config('app.debug') ? ' ['.$e->getMessage().']' : '';

                return redirect()->route('history')->with('error', 'The online payment service is not available right now. Please try again or choose another method.'.$why);
            }
        }

        return view('payments.gateway', ['payment' => $payment]);
    }

    /**
     * The customer comes back from the gateway's page. The webhook normally got here first; if not, we ask the
     * gateway for the status ourselves. The browser is never trusted: only a verified gateway answer marks it paid.
     */
    public function returnFromGateway(Request $request, Payment $payment, PaymentGateway $gateway, PaymentService $payments)
    {
        $this->authorizePayment($request, $payment);

        // Back from the gateway without paying (Stripe's "back" link) → close that checkout first.
        if ($request->boolean('cancelled') && $payment->payment_status === 'pending' && $payment->gateway_reference) {
            try { $gateway->cancelCheckout($payment); } catch (\Throwable $e) { report($e); }
        }

        if ($payment->payment_status === 'pending' && $payment->gateway_reference && ($result = $gateway->queryStatus($payment))) {
            $payments->applyGatewayResult($payment, $result);
            $payment->refresh();
        }

        if ($payment->payment_status === 'paid') {
            return $this->afterSuccess($payment);
        }

        $reason = $payment->gateway_payload['message'] ?? null;
        if ($payment->payment_status === 'failed') {
            $cancelled = ($payment->gateway_payload['status'] ?? null) === 'cancelled';
            $msg = $cancelled
                ? 'Payment cancelled'.($reason === 'Checkout expired' ? ' (the payment page expired)' : '').'. You can choose a method and pay again.'
                : 'Payment failed'.($reason ? ': '.$reason : '').'. Please try again or choose another method.';

            return $payment->order_id
                ? redirect()->route('orders.pay', $payment->order_id)->with('error', $msg)
                : redirect()->route('bookings.deposit', $payment->booking_id)->with('error', $msg);
        }

        // Still pending (e.g. the gateway has not finished yet).
        return $payment->order_id
            ? redirect()->route('account.orders.show', $payment->order_id)->with('warning', 'We are waiting for the payment service to confirm your payment. This page will update by itself.')
            : redirect()->route('account.bookings.show', $payment->booking_id)->with('warning', 'We are waiting for the payment service to confirm your deposit. This page will update by itself.');
    }

    /** QR image of a payment method (public – customers scan it). */
    public function qr(PaymentMethod $paymentMethod)
    {
        abort_unless($paymentMethod->hasQr(), 404);

        return response()->file(Storage::disk('public')->path($paymentMethod->qr_image), ['Cache-Control' => 'public, max-age=86400']);
    }

    /** "I have paid" – QR / transfer methods: save the transaction ID and screenshot, then wait for the admin. */
    public function submit(Request $request, Payment $payment)
    {
        $this->authorizePayment($request, $payment);
        $payment->load('order', 'booking', 'method');

        if ($payment->payment_status !== 'pending' || $payment->submitted_at) {
            return redirect()->route('pay.gateway', $payment);
        }
        if ($payment->booking && $payment->booking->booking_status === 'cancelled') {
            $payment->update(['payment_status' => 'failed']);

            return redirect()->route('account.bookings.show', $payment->booking_id)
                ->with('error', 'This booking was released because the deposit was not sent in time. Please book again.');
        }

        $data = $request->validate([
            'transaction_reference' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[A-Za-z0-9\-\s\/#]+$/'],
            'receipt' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],   // v3: the slip image is required
        ], [
            'transaction_reference.required' => 'Enter the Slip ID (transaction ID) shown in your payment app.',
            'receipt.required' => 'Upload the image of your payment slip – it is needed to continue.',
            'receipt.uploaded' => 'The slip image could not be uploaded. Use an image up to 4 MB.',
            'transaction_reference.regex' => 'The transaction ID may only contain letters, numbers, spaces and - / #.',
            'receipt.image' => 'The slip must be an image (PNG, JPG or WEBP).',
            'receipt.mimes' => 'The slip must be an image (PNG, JPG or WEBP).',
            'receipt.max' => 'The slip image may be at most 4 MB.',
        ]);

        DB::transaction(function () use ($request, $payment, $data) {
            $payment->update([
                'transaction_reference' => trim($data['transaction_reference']),
                'receipt_image' => $request->file('receipt')->store('payment-receipts', 'local'),
                'submitted_at' => now(),
            ]);
            $payment->order?->update(['payment_status' => 'pending']);
            $payment->booking?->statusHistory()->create([
                'status' => $payment->booking->booking_status, 'changed_by' => null,
                'note' => '30% deposit '.ks($payment->amount).' sent with '.$payment->payment_method.' (ref '.$payment->transaction_reference.') – waiting for verification',
            ]);
        });

        $msg = 'Thank you! We received your '.$payment->payment_method.' payment details and will verify them shortly. You will get a notification.';

        return $payment->order_id
            ? redirect()->route('account.orders.show', $payment->order_id)->with('success', $msg)
            : redirect()->route('account.bookings.show', $payment->booking_id)->with('success', $msg);
    }

    /** The uploaded payment screenshot – visible to the customer who paid and to admins. */
    public function proof(Request $request, Payment $payment)
    {
        if (! $request->user()->isAdmin()) $this->authorizePayment($request, $payment);
        abort_unless($payment->receipt_image && Storage::disk('local')->exists($payment->receipt_image), 404);

        // Private (only this customer and admins) but cacheable in the browser: the thumbnail and the
        // full-size viewer on Admin → Payments load the image once.
        return response()->file(Storage::disk('local')->path($payment->receipt_image))->setPrivate()->setMaxAge(86400);
    }

    public function result(Request $request, Payment $payment)
    {
        $this->authorizePayment($request, $payment);
        $outcome = $request->validate(['outcome' => ['required', 'in:success,failure,cancel']])['outcome'];

        if ($payment->payment_status !== 'pending') {
            return redirect()->route('pay.gateway', $payment);
        }
        // Instant success / failure only exists for the online card gateway; QR / transfer payments are verified by the admin.
        if ($payment->submitted_at || ($outcome !== 'cancel' && $payment->method && $payment->method->isManual())) {
            return redirect()->route('pay.gateway', $payment);
        }
        if ($payment->booking && $payment->booking->booking_status === 'cancelled') {
            $payment->update(['payment_status' => 'failed']);

            return redirect()->route('account.bookings.show', $payment->booking_id)
                ->with('error', 'This booking was released because the deposit was not paid in time. Please book again.');
        }

        // Cancel and go back → payment method page.
        if ($outcome === 'cancel') {
            $payment->update(['payment_status' => 'failed']);
            $payment->order?->update(['payment_status' => 'unpaid']);

            return $payment->order_id
                ? redirect()->route('orders.pay', $payment->order_id)->with('error', 'Payment cancelled. Your order is saved – you can pay any time.')
                : redirect()->route('bookings.deposit', $payment->booking_id)->with('error', 'Payment cancelled. Your booking is held for a short time – please pay the deposit to keep it.');
        }

        // Payment successful? → No: record the failed attempt and open the gateway again.
        if ($outcome === 'failure') {
            DB::transaction(function () use ($payment, &$retry) {
                $payment->update(['payment_status' => 'failed']);
                $payment->order?->update(['payment_status' => 'failed']);
                $retry = $payment->replicate(['payment_status', 'paid_at', 'created_at']);
                $retry->payment_status = 'pending';
                $retry->save();
            });

            return redirect()->route('pay.gateway', $retry)->with('error', 'Payment failed. Please check your '.$payment->payment_method.' account and try again.');
        }

        // Yes → save the payment, update the order / booking.
        app(PaymentService::class)->markPaid(
            $payment,
            null,
            $payment->order_id
                ? 'Paid in full with '.$payment->payment_method.' – ready to pack'
                : '30% deposit '.ks($payment->amount).' paid with '.$payment->payment_method.' – waiting for confirmation',
            ['transaction_reference' => 'TXN-'.strtoupper(Str::random(10))],
        );

        return $this->afterSuccess($payment->fresh());
    }

    private function afterSuccess(Payment $payment)
    {
        return $payment->order_id
            ? redirect()->route('account.orders.show', $payment->order_id)->with('success', 'Payment successful! Thank you for your order.')
            : redirect()->route('account.bookings.show', $payment->booking_id)->with('success', 'Deposit paid! Keep your booking token safe.');
    }

    private function authorizePayment(Request $request, Payment $payment): void
    {
        $owner = $payment->order?->user_id ?? $payment->booking?->user_id;
        abort_unless((int) $owner === (int) $request->user()->user_id, 403);
    }
}
