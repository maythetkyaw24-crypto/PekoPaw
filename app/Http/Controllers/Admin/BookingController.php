<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Notifications\CustomerNotice;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Flowchart 3 – Booking Management (Hotel & Spa)
 * View Booking List → Review booking, time slot & 30% deposit → Action?
 *   Cancel  → Cancel booking → Release slot, notify customer, save history → End
 *   Confirm → Confirm booking, issue token, save history
 * → Customer arrives: check token → Valid? No → Deny service & notify customer
 *   Yes → Spa: provide service | Hotel: assign room → Service finished
 * → Collect remaining 70% → Balance paid? No → Send payment reminder (pay again)
 *   Yes → Save payment, mark token used & booking completed → End
 */
class BookingController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, Booking::STATUSES, true) ? $request->status : null;

        // Search + service date, applied the same way to the list, the status counts and the type tabs.
        $filters = fn ($q) => $q
            ->when($request->date, fn ($q, $d) => $q->where(fn ($w) => $w
                ->where(fn ($s) => $s->where('booking_type', 'spa')->whereDate('spa_date', $d))
                ->orWhere(fn ($h) => $h->where('booking_type', 'hotel')->whereDate('hotel_checkin_date', '<=', $d)->whereDate('hotel_checkout_date', '>', $d))))
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('token', 'like', "%$t%")
                ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', "%$t%"))
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$t%"))));

        // Per type: total + "to review" (pending) – shown on the Hotel / Spa tabs.
        $typeCounts = $filters(Booking::query())
            ->selectRaw("booking_type, count(*) as total, sum(case when booking_status = 'pending' then 1 else 0 end) as pending")
            ->groupBy('booking_type')->get()->keyBy('booking_type');

        // Hotel and Spa are separate views (Hotel by default). A link without a type (e.g. the bell's "Bookings to
        // confirm") opens Spa when only Spa has matching bookings for that status, so nothing is hidden.
        $type = in_array($request->type, ['hotel', 'spa', 'all'], true) ? $request->type : null;
        if (! $type) {
            $type = 'hotel';
            if ($status) {
                $byType = $filters(Booking::query())->where('booking_status', $status)
                    ->selectRaw('booking_type, count(*) as total')->groupBy('booking_type')->pluck('total', 'booking_type');
                if (! ($byType['hotel'] ?? 0) && ($byType['spa'] ?? 0)) $type = 'spa';
            }
        }
        $ofType = fn ($q) => $type === 'all' ? $q : $q->where('booking_type', $type);

        $bookings = $ofType($filters(Booking::with('user', 'pet', 'roomType', 'room', 'payments', 'items')))
            ->when($status, fn ($q, $s) => $q->where('booking_status', $s))
            ->latest()->paginate(15)->withQueryString();

        $counts = $ofType($filters(Booking::query()))
            ->selectRaw('booking_status, count(*) as total')->groupBy('booking_status')->pluck('total', 'booking_status');

        return view('admin.bookings.index', compact('bookings', 'counts', 'type', 'status', 'typeCounts'));
    }

    /** Review Booking, Time Slot and Paid 30% Deposit. */
    public function show(Booking $booking)
    {
        $booking->load('user', 'pet.animalCategory', 'roomType', 'room', 'handler', 'payments', 'statusHistory.changer');

        $freeRooms = $booking->booking_type === 'hotel'
            ? Room::where('room_type_id', $booking->room_type_id)
                ->where(fn ($q) => $q->where('status', 'available')->orWhere('room_id', $booking->room_id))
                ->orderBy('room_number')->get()
            : collect();

        return view('admin.bookings.show', compact('booking', 'freeRooms'));
    }

    /** Action = Confirm → Confirm Booking, Issue Token & Save Status History. */
    public function confirm(Request $request, Booking $booking)
    {
        $booking->load('payments', 'pet', 'user');

        if ($booking->booking_status !== 'pending') {
            return back()->with('error', 'Only pending bookings can be confirmed.');
        }
        if (! $booking->depositPaid()) {
            return back()->with('error', 'The 30% deposit ('.ks($booking->depositAmount()).') is not paid yet.');
        }

        $booking->moveTo('confirmed', $request->user()->user_id, 'Deposit checked, token issued', ['token_status' => 'active']);

        $booking->user->notify(new CustomerNotice(
            'Booking '.$booking->code().' confirmed',
            'Your '.$booking->booking_type.' booking for '.$booking->pet->name.' is confirmed. Show token '.$booking->token.' when you arrive.',
            route('account.bookings.show', $booking),
        ));

        return back()->with('success', 'Booking confirmed. Token '.$booking->token.' was sent to the customer.');
    }

    /** Action = Cancel → Cancel Booking → Release Slot, Notify Customer & Save Status History. */
    public function cancel(Request $request, Booking $booking, BookingService $service)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if (in_array($booking->booking_status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'This booking can no longer be cancelled.');
        }

        $service->cancel($booking->load('user', 'pet'), $request->user()->user_id, $data['reason'] ?? null);

        return back()->with('success', 'Booking cancelled, its time / room released and customer notified.');
    }

    /** Customer Arrives: Check Booking Token → Token Valid? */
    public function checkToken(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:64']]);
        $booking = Booking::with('user', 'pet', 'roomType')->where('token', strtoupper(trim($data['token'])))->first();

        if (! $booking) {
            return back()->with('error', 'Token not valid: no booking found for "'.$data['token'].'".');
        }

        $problem = match (true) {
            $booking->token_status !== 'active' => 'token is '.label($booking->token_status),
            $booking->booking_status !== 'confirmed' => 'booking is '.label($booking->booking_status),
            $booking->booking_type === 'spa' && ! $booking->spa_date->isToday() => 'appointment is on '.$booking->spa_date->format('j M Y'),
            $booking->booking_type === 'hotel' && $booking->hotel_checkin_date->isFuture() => 'check-in date is '.$booking->hotel_checkin_date->format('j M Y'),
            default => null,
        };

        if ($problem) {
            // No → Deny Service & Notify Customer
            $booking->statusHistory()->create(['status' => $booking->booking_status, 'changed_by' => $request->user()->user_id, 'note' => 'Service denied: '.$problem]);
            $booking->user->notify(new CustomerNotice(
                'Booking '.$booking->code().': service denied',
                'We could not accept your token today because the '.$problem.'. Please contact us.',
                route('account.bookings.show', $booking),
            ));

            return redirect()->route('admin.bookings.show', $booking)->with('error', 'Service denied – '.$problem.'. The customer was notified.');
        }

        $request->session()->put('token_checked.'.$booking->booking_id, true);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', 'Token valid. '.($booking->booking_type === 'hotel' ? 'Assign a room to check the pet in.' : 'Start the spa service.'));
    }

    /** Token valid → Spa: Provide Service | Hotel: Assign Room. */
    public function arrive(Request $request, Booking $booking)
    {
        if ($booking->booking_status !== 'confirmed' || $booking->token_status !== 'active'
            || ! $request->session()->has('token_checked.'.$booking->booking_id)) {
            return back()->with('error', 'Check the customer\'s booking token first.');
        }

        $by = $request->user()->user_id;

        if ($booking->booking_type === 'hotel') {
            $data = $request->validate(['room_id' => ['required', 'exists:rooms,room_id']]);
            $room = Room::where('room_type_id', $booking->room_type_id)->findOrFail($data['room_id']);

            if ($room->status !== 'available') {
                return back()->with('error', "Room {$room->room_number} is not available.");
            }

            DB::transaction(function () use ($booking, $room, $by) {
                $room->update(['status' => 'occupied']);
                $booking->moveTo('checked_in', $by, "Pet arrived, room {$room->room_number} assigned", ['room_id' => $room->room_id, 'handled_by' => $by]);
            });

            $request->session()->forget('token_checked.'.$booking->booking_id);

            return back()->with('success', "Checked in to room {$room->room_number}.");
        }

        $booking->moveTo('checked_in', $by, 'Pet arrived, spa service started (grooming & bath)', ['handled_by' => $by]);
        $request->session()->forget('token_checked.'.$booking->booking_id);

        return back()->with('success', 'Spa service started.');
    }

    /** Service Finished (hotel room goes to cleaning). */
    public function finish(Request $request, Booking $booking)
    {
        if ($booking->booking_status !== 'checked_in') {
            return back()->with('error', 'The service has not started yet.');
        }

        DB::transaction(function () use ($booking, $request) {
            if ($booking->room_id) {
                Room::whereKey($booking->room_id)->update(['status' => 'cleaning']);
            }
            $booking->moveTo('service_finished', $request->user()->user_id, $booking->booking_type === 'hotel' ? 'Stay finished, pet picked up' : 'Spa service finished');
        });

        return back()->with('success', 'Service finished. Collect the remaining balance.');
    }

    /** Collect Remaining Bill 70% → Balance Paid? Yes → Save payment, mark token used & booking completed. */
    public function collectBalance(Request $request, Booking $booking)
    {
        $booking->load('payments');
        $balance = $booking->balanceAmount();

        $data = $request->validate([
            'payment_method' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(['Cash'], \App\Models\PaymentMethod::active()->pluck('name')->all()))],
            // The admin types the amount actually received – it must be exactly the remaining balance.
            'amount_received' => ['required', 'numeric', 'min:0', function ($attr, $value, $fail) use ($balance) {
                if (abs((float) $value - $balance) > 0.009) {
                    $fail('Amount received must be exactly the remaining balance of '.ks($balance).' (you entered '.ks((float) $value).').');
                }
            }],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
        ], [
            'amount_received.required' => 'Enter the amount received ('.ks($balance).').',
            'amount_received.numeric' => 'Amount received must be a number, e.g. '.(int) $balance.'.',
        ]);

        if (! in_array($booking->booking_status, ['service_finished'], true)) {
            return back()->with('error', 'Finish the service before collecting the balance.');
        }
        if ($balance <= 0) {
            return back()->with('error', 'Nothing left to collect.');
        }

        DB::transaction(function () use ($booking, $balance, $data, $request) {
            Payment::create([
                'order_id' => null,
                'booking_id' => $booking->booking_id,
                'payment_method' => $data['payment_method'],
                'amount' => $balance,
                'payment_status' => 'paid',
                'transaction_reference' => ($data['transaction_reference'] ?? null) ?: strtoupper($data['payment_method']).'-'.now()->format('YmdHis'),
                'paid_at' => now(),
            ]);
            $booking->moveTo('completed', $request->user()->user_id, ks($balance).' balance paid ('.$data['payment_method'].')', ['token_status' => 'used']);
        });

        return back()->with('success', ks($balance).' received. Booking completed and token marked as used.');
    }

    /** Balance Paid? No → Send Payment Reminder to Customer. */
    public function remind(Request $request, Booking $booking)
    {
        $booking->load('payments', 'user');
        $balance = $booking->balanceAmount();

        if ($balance <= 0 || $booking->booking_status !== 'service_finished') {
            return back()->with('error', 'No unpaid balance for this booking.');
        }

        $booking->user->notify(new CustomerNotice(
            'Payment reminder for '.$booking->code(),
            'Please pay the remaining balance of '.ks($balance).' for '.$booking->title().'.',
            route('account.bookings.show', $booking),
        ));
        $booking->statusHistory()->create(['status' => $booking->booking_status, 'changed_by' => $request->user()->user_id, 'note' => 'Payment reminder sent ('.ks($balance).')']);

        return back()->with('success', 'Payment reminder sent to the customer.');
    }
}
