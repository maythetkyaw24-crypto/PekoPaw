<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SpaPackage;
use App\Models\User;
use App\Notifications\CustomerNotice;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Spa and hotel booking rules. There are no slot tables: availability is always computed from the
 * intervals stored on active (non-cancelled) bookings.
 *
 *  Spa   – end = start + package minutes + add-on minutes; must fit in opening hours; at no moment of
 *          [start, end) may `shop.spa.stations` or more spa bookings already be running.
 *          Overlap: spa_date = $date AND spa_start_time < $newEnd AND spa_end_time > $newStart.
 *  Hotel – rooms in service (not maintenance) of the room type minus the active bookings of that type that
 *          overlap: hotel_checkin_date < $newCheckout AND hotel_checkout_date > $newCheckin – checked night by night.
 */
class BookingService
{
    /* ===================================================================== SPA */

    /** Package minutes + every chosen add-on's minutes. */
    public function spaDuration(SpaPackage $package, Collection $addons): int
    {
        return (int) $package->duration_minutes + (int) $addons->sum('duration_minutes');
    }

    /** Start times ("H:i") still bookable on $date for an appointment of $minutes. */
    public function spaStartTimes(Carbon $date, int $minutes, ?int $ignoreBookingId = null, ?Collection $dayBookings = null): array
    {
        return array_values(array_map(fn ($s) => $s['time'],
            array_filter($this->spaTimeGrid($date, $minutes, $ignoreBookingId, $dayBookings), fn ($s) => $s['status'] === 'ok')));
    }

    /**
     * Every start time of the day with its status, for the time picker:
     *   ok   – bookable
     *   past – today and the start time has passed (or is closer than `lead_minutes` from now, local shop time)
     *   full – all grooming stations are busy at some moment of the appointment
     * `ts` is the start as a Unix timestamp, so the page can disable times live as the clock passes them.
     */
    public function spaTimeGrid(Carbon $date, int $minutes, ?int $ignoreBookingId = null, ?Collection $dayBookings = null): array
    {
        $cfg = config('shop.spa');
        if ($minutes < 1 || $date->lt(today()) || $date->gt(today()->addDays($cfg['days_ahead']))) {
            return [];
        }

        $dayBookings ??= $this->spaIntervals($date, $date, $ignoreBookingId)->get($date->toDateString(), collect());
        $open = Carbon::parse($date->toDateString().' '.$cfg['open']);
        $close = Carbon::parse($date->toDateString().' '.$cfg['close']);
        $earliest = now()->addMinutes($cfg['lead_minutes']);   // now() is in APP_TIMEZONE (Asia/Yangon) – see config/app.php

        $grid = [];
        for ($t = $open->copy(); $t->copy()->addMinutes($minutes)->lte($close); $t->addMinutes($cfg['step_minutes'])) {
            $end = $t->copy()->addMinutes($minutes);
            $status = $t->lt($earliest) ? 'past'
                : ($this->spaConcurrent($dayBookings, $t->format('H:i:s'), $end->format('H:i:s')) < $cfg['stations'] ? 'ok' : 'full');
            $grid[] = ['time' => $t->format('H:i'), 'end' => $end->format('H:i'), 'status' => $status, 'ts' => $t->getTimestamp()];
        }

        return $grid;
    }

    /** [date => number of bookable start times] for every day of the month (only today … days_ahead). */
    public function spaFreeDays(Carbon $month, int $minutes, ?int $ignoreBookingId = null): array
    {
        $from = $month->copy()->startOfMonth()->max(today());
        $to = $month->copy()->endOfMonth()->startOfDay()->min(today()->addDays(config('shop.spa.days_ahead')));
        if ($from->gt($to)) return [];

        $byDay = $this->spaIntervals($from, $to, $ignoreBookingId);
        $free = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $n = count($this->spaStartTimes($d, $minutes, null, $byDay->get($d->toDateString(), collect())));
            if ($n > 0) $free[$d->toDateString()] = $n;
        }

        return $free;
    }

    /**
     * User flowchart – Spa booking: pet → package (+ add-on services) → date & start time → create booking.
     * $replace: the customer's own unpaid pending booking that this one replaces (changed in the wizard).
     */
    public function bookSpa(User $user, Pet $pet, SpaPackage $package, Collection $addons, Carbon $date, string $startTime,
                            ?string $note = null, ?Booking $replace = null): Booking
    {
        $this->assertOwnsPets($user, collect([$pet]));
        $this->releaseExpiredHolds();

        $minutes = $this->spaDuration($package, $addons);
        $start = Carbon::parse($date->toDateString().' '.$startTime);
        $end = $start->copy()->addMinutes($minutes);
        $cfg = config('shop.spa');

        // Operating hours, grid and lead time.
        if ($date->lt(today()) || $date->gt(today()->addDays($cfg['days_ahead']))) {
            throw ValidationException::withMessages(['spa_date' => 'Please choose a date within the next '.$cfg['days_ahead'].' days.']);
        }
        if ($start->lt(Carbon::parse($date->toDateString().' '.$cfg['open'])) || $end->gt(Carbon::parse($date->toDateString().' '.$cfg['close']))) {
            throw ValidationException::withMessages(['spa_start_time' => "This {$minutes}-minute appointment must start after {$cfg['open']} and finish by {$cfg['close']}."]);
        }
        if ($start->minute % $cfg['step_minutes'] !== 0) {
            throw ValidationException::withMessages(['spa_start_time' => 'Please choose one of the listed start times.']);
        }
        if ($start->lt(now()->addMinutes($cfg['lead_minutes']))) {
            throw ValidationException::withMessages(['spa_start_time' => 'This time has passed or is too soon. Please choose a later time.']);
        }

        return $this->withLock('spa-day-'.$date->toDateString(), fn () => DB::transaction(function () use ($user, $pet, $package, $addons, $date, $start, $end, $note, $replace, $cfg) {
            if ($replace) $this->discardForReplacement($replace, $user);

            $running = Booking::spaOverlapping($date->toDateString(), $start->format('H:i:s'), $end->format('H:i:s'))
                ->lockForUpdate()->get(['booking_id', 'spa_start_time', 'spa_end_time'])
                ->map(fn ($b) => [Booking::time($b->spa_start_time), Booking::time($b->spa_end_time)]);

            if ($this->spaConcurrent($running, $start->format('H:i:s'), $end->format('H:i:s')) >= $cfg['stations']) {
                throw ValidationException::withMessages(['spa_start_time' => 'Sorry, all spa stations are busy at '.$start->format('g:i A').' for this appointment length. Please choose another time.']);
            }

            $booking = Booking::create([
                'user_id' => $user->user_id,
                'pet_id' => $pet->pet_id,
                'booking_type' => 'spa',
                'spa_date' => $date->toDateString(),
                'spa_start_time' => $start->format('H:i:s'),
                'spa_end_time' => $end->format('H:i:s'),
                'token' => $this->newToken(),
                'token_status' => 'active',
                'total_amount' => (float) $package->price + (float) $addons->sum('price'),
                'booking_status' => 'pending',
                'customer_note' => $note,
            ]);

            $booking->items()->create([
                'item_type' => 'package', 'spa_package_id' => $package->spa_package_id, 'service_id' => null,
                'item_name' => $package->name, 'duration_minutes' => $package->duration_minutes, 'price' => $package->price,
            ]);
            foreach ($addons as $service) {
                $booking->items()->create([
                    'item_type' => 'service', 'spa_package_id' => null, 'service_id' => $service->service_id,
                    'item_name' => $service->name, 'duration_minutes' => $service->duration_minutes, 'price' => $service->price,
                ]);
            }
            $booking->pets()->attach($pet->pet_id);
            $booking->statusHistory()->create(['status' => 'pending', 'changed_by' => null,
                'note' => 'Spa booking created by customer ('.$start->format('g:i A').' – '.$end->format('g:i A').')'.($replace ? ', replaces '.$replace->code() : '')]);

            return $booking;
        }));
    }

    /** Active spa bookings between two days as [date => [[start, end], …]]. */
    public function spaIntervals(Carbon $from, Carbon $to, ?int $ignoreBookingId = null): Collection
    {
        $this->releaseExpiredHolds();

        return Booking::active()->where('booking_type', 'spa')
            ->whereDate('spa_date', '>=', $from->toDateString())->whereDate('spa_date', '<=', $to->toDateString())
            ->when($ignoreBookingId, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->get(['booking_id', 'spa_date', 'spa_start_time', 'spa_end_time'])
            ->groupBy(fn ($b) => $b->spa_date->toDateString())
            ->map(fn ($day) => $day->map(fn ($b) => [Booking::time($b->spa_start_time), Booking::time($b->spa_end_time)])->values());
    }

    /**
     * The most spa bookings running at the same moment inside [start, end).
     * The busiest moment is always the new start or the start of a booking that begins inside the window.
     */
    public function spaConcurrent(Collection $intervals, string $start, string $end): int
    {
        $start = Booking::time($start);
        $end = Booking::time($end);
        $overlapping = $intervals->filter(fn ($i) => $i[0] < $end && $i[1] > $start);
        $points = $overlapping->pluck(0)->filter(fn ($s) => $s > $start)->push($start)->unique();

        return (int) $points->map(fn ($p) => $overlapping->filter(fn ($i) => $i[0] <= $p && $i[1] > $p)->count())->max();
    }

    /* =================================================================== HOTEL */

    /** Rooms of the type that can be sold (everything except rooms under maintenance). */
    public function roomsInService(RoomType $type): int
    {
        return Room::where('room_type_id', $type->room_type_id)->where('status', '!=', 'maintenance')->count();
    }

    /**
     * Free rooms of a room type for every night in [from, to):
     * rooms in service − active bookings whose stay overlaps that night (checkin < night+1 AND checkout > night).
     */
    public function freeRoomsByNight(RoomType $type, Carbon $from, Carbon $to, ?int $ignoreBookingId = null): array
    {
        $this->releaseExpiredHolds();
        $rooms = $this->roomsInService($type);

        $stays = Booking::hotelOverlapping($type->room_type_id, $from->toDateString(), $to->toDateString())
            ->when($ignoreBookingId, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->get(['booking_id', 'hotel_checkin_date', 'hotel_checkout_date']);

        $free = [];
        for ($d = $from->copy(); $d->lt($to); $d->addDay()) {
            $taken = $stays->filter(fn ($b) => $b->hotel_checkin_date->lte($d) && $b->hotel_checkout_date->gt($d))->count();
            $free[$d->toDateString()] = max(0, $rooms - $taken);
        }

        return $free;
    }

    /** Rooms still free for the whole stay (the tightest night). */
    public function freeRoomsForStay(RoomType $type, Carbon $checkin, Carbon $checkout, ?int $ignoreBookingId = null): int
    {
        $nights = $this->freeRoomsByNight($type, $checkin, $checkout, $ignoreBookingId);

        return $nights ? min($nights) : 0;
    }

    /**
     * User flowchart – Hotel booking: room type → pet(s) → check-in & check-out → create booking.
     * room_id stays NULL until the pet physically checks in.
     */
    public function bookHotel(User $user, Collection $pets, RoomType $type, Carbon $checkin, Carbon $checkout,
                              ?string $note = null, ?Booking $replace = null): Booking
    {
        $this->assertOwnsPets($user, $pets);
        $cfg = config('shop.hotel');

        if ($pets->count() > $type->max_pets) {
            throw ValidationException::withMessages(['pet_ids' => "{$type->name} allows up to {$type->max_pets} pet(s)."]);
        }
        if ($checkin->lt(today()) || $checkout->lte($checkin)) {
            throw ValidationException::withMessages(['checkin' => 'Please choose a check-out date after the check-in date.']);
        }
        if ($checkin->gt(today()->addDays($cfg['days_ahead'])) || $checkin->diffInDays($checkout) > $cfg['max_nights']) {
            throw ValidationException::withMessages(['checkin' => 'Stays can start within '.$cfg['days_ahead'].' days and last up to '.$cfg['max_nights'].' nights.']);
        }

        return $this->withLock('hotel-type-'.$type->room_type_id, fn () => DB::transaction(function () use ($user, $pets, $type, $checkin, $checkout, $note, $replace) {
            RoomType::whereKey($type->room_type_id)->lockForUpdate()->first();   // one booking at a time per room type
            if ($replace) $this->discardForReplacement($replace, $user);

            $nights = $this->freeRoomsByNight($type, $checkin, $checkout);
            $full = collect($nights)->filter(fn ($n) => $n < 1);
            if ($full->isNotEmpty()) {
                throw ValidationException::withMessages(['checkin' => 'Sorry, '.$type->name.' is full on '.Carbon::parse($full->keys()->first())->format('j M').'. Please choose other dates.']);
            }

            $booking = Booking::create([
                'user_id' => $user->user_id,
                'pet_id' => $pets->first()->pet_id,
                'booking_type' => 'hotel',
                'room_type_id' => $type->room_type_id,
                'room_id' => null,
                'hotel_checkin_date' => $checkin->toDateString(),
                'hotel_checkout_date' => $checkout->toDateString(),
                'token' => $this->newToken(),
                'token_status' => 'active',
                'total_amount' => count($nights) * (float) $type->price_per_night,
                'booking_status' => 'pending',
                'customer_note' => $note,
            ]);
            $booking->pets()->attach($pets->pluck('pet_id')->all());
            $booking->statusHistory()->create(['status' => 'pending', 'changed_by' => null,
                'note' => 'Hotel booking created by customer ('.count($nights).' nights)'.($replace ? ', replaces '.$replace->code() : '')]);

            return $booking;
        }));
    }

    /* ================================================================ COMMON */

    /** Cancel a booking: its interval stops counting at once. Saves status history and notifies the customer. */
    public function cancel(Booking $booking, ?int $by = null, ?string $reason = null, bool $refundDeposit = false, bool $notify = true): void
    {
        DB::transaction(function () use ($booking, $by, $reason, $refundDeposit) {
            $refunded = $refundDeposit ? app(RefundService::class)->refundPaid($booking->payments()) : 0.0;   // Stripe → real refund first
            $closed = $booking->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
            if ($booking->room_id) {
                Room::whereKey($booking->room_id)->where('status', 'occupied')->update(['status' => 'cleaning']);
            }
            // The history note says what happened to the money, so it matches the payment rows.
            $kept = (float) $booking->payments()->where('payment_status', 'paid')->sum('amount');
            $money = array_filter([
                $refunded > 0 ? 'Deposit '.ks($refunded).' refunded' : null,
                $kept > 0 ? 'Deposit '.ks($kept).' kept (not refundable)' : null,
                $closed > 0 ? $closed.' unfinished payment '.\Illuminate\Support\Str::plural('attempt', $closed).' closed' : null,
            ]);
            $tail = $money ? ' · '.implode(' · ', $money) : '';
            $note = mb_substr($reason ?: 'Booking cancelled', 0, 500 - mb_strlen($tail)).$tail;   // note column is 500 chars
            $booking->moveTo('cancelled', $by, $note, ['token_status' => 'cancelled']);
        });

        if ($notify) {
            $booking->user->notify(new CustomerNotice(
                'Booking '.$booking->code().' cancelled',
                'Your booking for '.$booking->petNames().' was cancelled.'.($reason ? ' Reason: '.$reason : '')
                    .($refundDeposit ? ' Your deposit will be refunded.' : ($booking->paidAmount() > 0 ? ' The deposit is not refunded.' : '')),
                route('account.bookings.show', $booking),
            ));
        }
    }

    /**
     * Pending bookings without any paid deposit hold their time/room for `shop.unpaid_hold_minutes`, then they
     * are released (cancelled) so they stop blocking capacity.
     */
    public function releaseExpiredHolds(): int
    {
        static $ranAt = null;
        if ($ranAt && $ranAt->diffInSeconds(now()) < 30) return 0;   // at most twice a minute per request
        $ranAt = now();

        $expired = Booking::with('user', 'pets', 'payments')
            ->where('booking_status', 'pending')
            ->where('updated_at', '<', now()->subMinutes(config('shop.unpaid_hold_minutes', 30)))   // touched again when a payment is rejected
            ->whereDoesntHave('payments', fn ($p) => $p->where('payment_status', 'paid'))
            ->whereDoesntHave('payments', fn ($p) => $p->where('payment_status', 'pending')->whereNotNull('submitted_at'))      // QR payment sent, admin checking
            ->whereDoesntHave('payments', fn ($p) => $p->where('payment_status', 'pending')->where('created_at', '>', now()->subMinutes(15)))  // paying right now
            ->get();

        foreach ($expired as $booking) {
            $this->cancel($booking, null, 'Released automatically: the 30% deposit was not paid within '.config('shop.unpaid_hold_minutes', 30).' minutes');
        }

        return $expired->count();
    }

    /** The wizard "go back and change" case: drop the customer's own unpaid pending booking. */
    private function discardForReplacement(Booking $old, User $user): void
    {
        $old = Booking::with('payments')->lockForUpdate()->find($old->booking_id);
        if (! $old || (int) $old->user_id !== (int) $user->user_id || ! $old->isEditableByCustomer()) {
            return;   // already paid / cancelled / not theirs → keep it, just create the new one
        }

        if ($old->payments->isEmpty()) {
            $old->delete();   // items, pets and history cascade
        } else {
            $old->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
            $old->moveTo('cancelled', $user->user_id, 'Changed by customer before paying the deposit', ['token_status' => 'cancelled']);
        }
    }

    /** Serialise bookings for the same day / room type across requests (atomic cache lock when available). */
    private function withLock(string $key, \Closure $callback)
    {
        $store = Cache::getStore();
        if (! $store instanceof LockProvider) {
            return $callback();
        }

        return Cache::lock('peko-booking:'.$key, 15)->block(10, $callback);
    }

    private function assertOwnsPets(User $user, Collection $pets): void
    {
        if ($pets->isEmpty() || $pets->contains(fn ($p) => (int) $p->user_id !== (int) $user->user_id)) {
            throw ValidationException::withMessages(['pet_id' => 'Please choose one of your own pets.']);
        }
    }

    /** Secure random, customer-facing booking token like PP-7K3Q9X (never the sequential id). */
    private function newToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $token = 'PP-';
            for ($i = 0; $i < 6; $i++) {
                $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Booking::where('token', $token)->exists());

        return $token;
    }
}
