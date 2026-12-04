<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Spa & hotel bookings of the customer:
 * Deposit 30% bill → Select payment method → (gateway) → Display booking receipt + Token → Cancel booking?
 * Screens 16/20 (deposit), 17/21 (token), 25 (cancel).
 */
class BookingController extends Controller
{
    /** Screen 16 / 20 – pay a 30% deposit to confirm. */
    public function deposit(Request $request, Booking $booking)
    {
        $this->authorizeBooking($request, $booking);
        $booking->load('pets.animalCategory', 'items', 'roomType', 'payments');

        if ($booking->depositPaid() || $booking->booking_status === 'cancelled') {
            return redirect()->route('account.bookings.show', $booking);
        }
        if ($booking->payments->contains(fn ($p) => $p->awaitingVerification())) {
            return redirect()->route('account.bookings.show', $booking)->with('warning', 'Your deposit is being checked by our team. You will get a notification when it is verified.');
        }

        return view('bookings.deposit', ['booking' => $booking]);
    }

    public function payDeposit(Request $request, Booking $booking)
    {
        $this->authorizeBooking($request, $booking);
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'payment_method_id')->where('is_active', true)],
        ], ['payment_method_id.required' => 'Please choose a payment method.', 'payment_method_id.exists' => 'That payment method is not available any more. Please choose another.']);

        $booking->load('payments');
        if ($booking->depositPaid() || $booking->booking_status === 'cancelled' || $booking->payments->contains(fn ($p) => $p->awaitingVerification())) {
            return redirect()->route('account.bookings.show', $booking);
        }

        $method = PaymentMethod::findOrFail($data['payment_method_id']);
        $booking->payments()->where('payment_status', 'pending')->whereNull('submitted_at')->update(['payment_status' => 'failed']);

        $payment = Payment::create([
            'order_id' => null,
            'booking_id' => $booking->booking_id,
            'payment_method' => $method->name,
            'payment_method_id' => $method->payment_method_id,
            'amount' => $booking->depositAmount(),
            'payment_status' => 'pending',
        ]);

        return redirect()->route('pay.gateway', $payment);
    }

    /** Screen 17 / 21 – booking receipt with the booking token. */
    public function show(Request $request, Booking $booking)
    {
        $this->authorizeBooking($request, $booking);

        return view('bookings.show', [
            'booking' => $booking->load('pets.animalCategory', 'items', 'roomType', 'room', 'payments'),
        ]);
    }

    /** Screen 25 – Cancel this booking? (refund rules). */
    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeBooking($request, $booking);
        $booking->load('pets', 'items', 'roomType', 'payments');

        if (! $booking->canBeCancelledByCustomer()) {
            return redirect()->route('account.bookings.show', $booking)->with('error', 'This booking can no longer be cancelled.');
        }

        return view('bookings.cancel', ['booking' => $booking]);
    }

    public function confirmCancel(Request $request, Booking $booking, BookingService $service)
    {
        $this->authorizeBooking($request, $booking);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:100'],
            'comments' => ['nullable', 'string', 'max:400'],
        ]);
        $booking->load('pets', 'user', 'roomType', 'payments');

        if (! $booking->canBeCancelledByCustomer()) {
            return redirect()->route('account.bookings.show', $booking)->with('error', 'This booking can no longer be cancelled.');
        }

        $refund = $booking->freeCancellation() && $booking->paidAmount() > 0;
        try {
            $service->cancel($booking, $request->user()->user_id,
                'Cancelled by customer: '.$data['reason'].(! empty($data['comments']) ? ' – '.$data['comments'] : ''), $refund);
        } catch (\DomainException $e) {   // the card refund at Stripe failed – nothing was changed
            report($e);

            return redirect()->route('account.bookings.show', $booking)
                ->with('error', 'We could not refund your card payment right now, so the booking was not cancelled. Please try again in a few minutes or contact us.');
        }

        return redirect()->route('history', ['tab' => $booking->booking_type])
            ->with('success', 'Booking '.$booking->code().' was cancelled.'.($refund ? ' Your deposit will be refunded in 3–5 working days.' : ''));
    }

    private function authorizeBooking(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->user_id, 403);
    }
}
