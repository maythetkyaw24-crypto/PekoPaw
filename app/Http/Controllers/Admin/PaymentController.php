<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Notifications\CustomerNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin → Payments. QR / transfer payments arrive as "pending" with the customer's transaction ID (+ screenshot);
 * the admin checks the money arrived in the KBZPay / WavePay / bank account and approves or rejects.
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'verify');
        // 2-tier: "online" = paid through the gateway (PekoPay Sandbox or Stripe – they set gateway_reference),
        // "manual" = bank transfer with an uploaded slip that the admin verifies. (?channel=stripe = old links.)
        $channel = match ($request->get('channel')) { 'online', 'stripe' => 'online', 'manual' => 'manual', default => 'all' };
        $online = fn ($q) => $q->where(fn ($w) => $w->whereNotNull('gateway_reference')
            ->orWhereHas('method', fn ($m) => $m->where('type', 'online')));
        $manual = fn ($q) => $q->whereNull('gateway_reference')
            ->where(fn ($w) => $w->whereNull('payment_method_id')->orWhereHas('method', fn ($m) => $m->where('type', 'manual')));
        $stripe = fn ($q) => $q->where('gateway_reference', 'like', 'cs\_%');

        $payments = Payment::with('order.user', 'booking.user', 'method')
            ->when($status === 'verify', fn ($q) => $q->where('payment_status', 'pending')->whereNotNull('submitted_at'))
            ->when(! in_array($status, ['verify', 'all'], true), fn ($q) => $q->where('payment_status', $status))
            ->when($channel === 'online', $online)
            ->when($channel === 'manual', $manual)
            ->when($request->method_id, fn ($q, $m) => $q->where('payment_method_id', $m))
            ->orderByRaw('submitted_at IS NULL')->latest('submitted_at')->latest('created_at')
            ->paginate(15)->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'status' => $status,
            'channel' => $channel,
            'toVerify' => Payment::where('payment_status', 'pending')->whereNotNull('submitted_at')->count(),
            'totalPaid' => Payment::where('payment_status', 'paid')->sum('amount'),
            'paidOnline' => $online(Payment::where('payment_status', 'paid'))->sum('amount'),
            'paidManual' => $manual(Payment::where('payment_status', 'paid'))->sum('amount'),
            'refundedStripe' => $stripe(Payment::where('payment_status', 'refunded'))->sum('amount'),
            'gatewayName' => config('payments.driver') === 'stripe' ? 'Stripe' : 'PekoPay Sandbox',
        ]);
    }

    /** Money received: mark paid and update the order (confirmed) or the booking (deposit paid → admin confirms it). */
    public function approve(Request $request, Payment $payment)
    {
        if ($payment->payment_status !== 'pending') {
            return back()->with('error', 'This payment was already handled.');
        }
        $payment->load('order.user', 'booking.user');

        $marked = app(\App\Services\PaymentService::class)->markPaid(
            $payment,
            $request->user()->user_id,
            $payment->order_id
                ? $payment->payment_method.' payment verified – ready to pack'
                : '30% deposit '.ks($payment->amount).' verified ('.$payment->payment_method.', ref '.$payment->transaction_reference.')',
        );
        if (! $marked) {
            return back()->with('error', 'This payment was already handled.');
        }
        $payment->load('order.user', 'booking.user');

        $customer = $payment->order?->user ?? $payment->booking?->user;
        $customer?->notify(new CustomerNotice(
            ($payment->order ? 'Order '.$payment->order->code() : 'Deposit for '.$payment->booking->code()).' – payment received',
            'We received your '.ks($payment->amount).' '.$payment->payment_method.' payment. Thank you!'
                .($payment->booking ? ' We will confirm your booking and send your token shortly.' : ' We are preparing your order for delivery.'),
            $payment->order ? route('account.orders.show', $payment->order) : route('account.bookings.show', $payment->booking),
        ));

        return back()->with('success', $payment->booking_id
            ? 'Deposit approved. Open the booking to confirm it and issue the token.'
            : 'Payment approved. The order is now in Paid orders.');
    }

    /** Money not found / wrong amount: reject, tell the customer why; they can pay again. */
    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        if ($payment->payment_status !== 'pending') {
            return back()->with('error', 'This payment was already handled.');
        }
        $payment->load('order.user', 'booking.user');
        $reason = $data['reason'] ?? 'We could not find this transaction in our account.';

        DB::transaction(function () use ($payment, $request, $reason) {
            $payment->update(['payment_status' => 'failed']);
            $payment->order?->update(['payment_status' => 'failed']);
            if ($booking = $payment->booking) {
                $booking->touch();   // gives the customer a fresh 30-minute hold to pay again
                $booking->statusHistory()->create(['status' => $booking->booking_status, 'changed_by' => $request->user()->user_id,
                    'note' => 'Deposit payment rejected: '.$reason]);
            }
        });

        $customer = $payment->order?->user ?? $payment->booking?->user;
        $customer?->notify(new CustomerNotice(
            'Payment not verified',
            'Your '.$payment->payment_method.' payment (ref '.$payment->transaction_reference.') was not accepted: '.$reason.' Please pay again or contact us.',
            $payment->order ? route('orders.pay', $payment->order) : route('bookings.deposit', $payment->booking),
        ));

        return back()->with('success', 'Payment rejected. The customer was notified and can pay again.');
    }
}
