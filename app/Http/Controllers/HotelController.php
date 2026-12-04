<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\RoomType;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Flowchart "Hotel booking":
 * View hotel room → Choose room type → Select your pet → Select stay (check-in & check-out dates)
 * → Create hotel booking → Deposit 30% (Account\BookingController).
 * Availability = rooms in service − overlapping active bookings, night by night (no slot table).
 * "?modify={booking}" reopens the wizard for the customer's own unpaid pending hotel booking.
 */
class HotelController extends Controller
{
    /** Step 1 – rooms & suites (public). */
    public function index(Request $request, BookingService $bookings)
    {
        // Opening step 1 without ?modify starts a brand-new booking (nothing gets replaced).
        if ($request->user() && ! $request->filled('modify')) session()->forget('hotel');
        $modifying = $request->user() ? $this->startModify($request) : null;

        $roomTypes = RoomType::where('is_active', true)->withCount('rooms')->orderBy('price_per_night')->get()
            ->each(fn ($t) => $t->free_tonight = $bookings->freeRoomsForStay($t, today(), today()->addDay()));

        return view('hotel.index', ['roomTypes' => $roomTypes, 'modifying' => $modifying]);
    }

    /** Step 2 – select pet(s) and stay dates on an availability calendar. */
    public function stay(Request $request, RoomType $roomType, BookingService $bookings)
    {
        abort_unless($roomType->is_active, 404);
        $modifying = $this->startModify($request);

        $prefill = session('hotel.prefill', []);
        $month = $request->month ? Carbon::parse($request->month.'-01')
            : (! empty($prefill['checkin']) ? Carbon::parse($prefill['checkin'])->startOfMonth() : today()->startOfMonth());
        if ($month->lt(today()->startOfMonth())) $month = today()->startOfMonth();

        $free = $bookings->freeRoomsByNight($roomType, $month->copy()->startOfMonth(),
            $month->copy()->endOfMonth()->addDay()->startOfDay(), $modifying?->booking_id);

        return view('hotel.stay', [
            'roomType' => $roomType,
            'pets' => $request->user()->pets()->with('animalCategory')->orderBy('name')->get(),
            'month' => $month,
            'free' => $free,
            'checkin' => $request->checkin ?? ($prefill['checkin'] ?? null),
            'checkout' => $request->checkout ?? ($prefill['checkout'] ?? null),
            'chosenPets' => $prefill['pet_ids'] ?? null,
            'modifying' => $modifying,
            'maxNights' => config('shop.hotel.max_nights'),
        ]);
    }

    /** Create hotel booking (replaces the booking being changed, if any). */
    public function book(Request $request, RoomType $roomType, BookingService $bookings)
    {
        abort_unless($roomType->is_active, 404);
        $data = $request->validate([
            'pet_ids' => ['required', 'array', 'min:1', 'max:'.$roomType->max_pets],
            'pet_ids.*' => ['integer'],
            'checkin' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'checkout' => ['required', 'date_format:Y-m-d', 'after:checkin'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'pet_ids.required' => 'Please select at least one pet.',
            'pet_ids.max' => $roomType->name.' allows up to '.$roomType->max_pets.' pet(s).',
            'checkout.after' => 'Check-out must be after check-in.',
        ]);

        $pets = Pet::where('user_id', $request->user()->user_id)->whereIn('pet_id', $data['pet_ids'])->get();

        $booking = $bookings->bookHotel($request->user(), $pets, $roomType,
            Carbon::parse($data['checkin']), Carbon::parse($data['checkout']), $data['customer_note'] ?? null, $this->replaceable($request));

        session()->forget('hotel');

        return redirect()->route('bookings.deposit', $booking);
    }

    /** ?modify={id} → remember the unpaid booking being changed and prefill its pets & dates. */
    private function startModify(Request $request): ?Booking
    {
        if ($request->filled('modify')) {
            $booking = Booking::with('pets', 'payments')->where('user_id', $request->user()->user_id)
                ->where('booking_type', 'hotel')->find($request->integer('modify'));

            if ($booking && $booking->isEditableByCustomer()) {
                if ((int) session('hotel.replace') !== (int) $booking->booking_id) {
                    session(['hotel' => [
                        'replace' => $booking->booking_id,
                        'prefill' => [
                            'checkin' => $booking->hotel_checkin_date->toDateString(),
                            'checkout' => $booking->hotel_checkout_date->toDateString(),
                            'pet_ids' => $booking->pets->pluck('pet_id')->all(),
                        ],
                    ]]);
                }
            } else {
                session()->forget('hotel');
            }
        }

        return $this->replaceable($request);
    }

    private function replaceable(Request $request): ?Booking
    {
        $id = session('hotel.replace');
        if (! $id) return null;

        $booking = Booking::with('payments', 'roomType')->where('user_id', $request->user()->user_id)->find($id);

        return $booking && $booking->isEditableByCustomer() ? $booking : null;
    }
}
