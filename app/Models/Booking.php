<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Unified spa + hotel booking. No slot tables: the booked interval lives on the booking itself.
 *
 *   spa   → spa_date, spa_start_time, spa_end_time          (all hotel columns NULL)
 *   hotel → room_type_id, hotel_checkin_date, hotel_checkout_date, room_id at check-in (all spa columns NULL)
 */
class Booking extends Model
{
    /** Customers pay 30% online when booking; the remaining 70% is paid at the service. */
    const DEPOSIT_RATE = 0.30;
    /** Admin flow: pending → confirmed (token issued) → checked_in → service_finished → completed | cancelled. */
    const STATUSES = ['pending', 'confirmed', 'checked_in', 'service_finished', 'completed', 'cancelled'];
    const TOKEN_STATUSES = ['active', 'used', 'expired', 'cancelled'];

    const SPA_COLUMNS = ['spa_date', 'spa_start_time', 'spa_end_time'];
    const HOTEL_COLUMNS = ['room_type_id', 'room_id', 'hotel_checkin_date', 'hotel_checkout_date'];

    protected $table = 'bookings';
    protected $primaryKey = 'booking_id';

    protected $fillable = [
        'user_id', 'pet_id', 'booking_type',
        'spa_date', 'spa_start_time', 'spa_end_time',
        'room_type_id', 'room_id', 'hotel_checkin_date', 'hotel_checkout_date',
        'handled_by', 'token', 'token_status', 'total_amount', 'booking_status', 'customer_note',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'spa_date' => 'date',
            'hotel_checkin_date' => 'date',
            'hotel_checkout_date' => 'date',
        ];
    }

    /** Strict polymorphic null hygiene: a spa booking never carries hotel data and vice versa. */
    protected static function booted(): void
    {
        static::saving(function (Booking $b) {
            if ($b->booking_type === 'spa') {
                foreach (self::HOTEL_COLUMNS as $c) $b->{$c} = null;
                if (! $b->spa_date || ! $b->spa_start_time || ! $b->spa_end_time) {
                    throw new \LogicException('A spa booking needs spa_date, spa_start_time and spa_end_time.');
                }
                if (self::time($b->spa_end_time) <= self::time($b->spa_start_time)) {
                    throw new \LogicException('spa_end_time must be after spa_start_time.');
                }
            } elseif ($b->booking_type === 'hotel') {
                foreach (self::SPA_COLUMNS as $c) $b->{$c} = null;
                if (! $b->room_type_id || ! $b->hotel_checkin_date || ! $b->hotel_checkout_date) {
                    throw new \LogicException('A hotel booking needs room_type_id, hotel_checkin_date and hotel_checkout_date.');
                }
                if (Carbon::parse($b->hotel_checkout_date)->lte(Carbon::parse($b->hotel_checkin_date))) {
                    throw new \LogicException('hotel_checkout_date must be after hotel_checkin_date.');
                }
            } else {
                throw new \LogicException('booking_type must be spa or hotel.');
            }
        });
    }

    /** "9:00" / "09:00" / "09:00:00" → "09:00:00" */
    public static function time(?string $t): ?string
    {
        return $t === null ? null : Carbon::parse($t)->format('H:i:s');
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function pet(): BelongsTo { return $this->belongsTo(Pet::class, 'pet_id'); }
    public function pets(): BelongsToMany { return $this->belongsToMany(Pet::class, 'booking_pets', 'booking_id', 'pet_id'); }
    public function items(): HasMany { return $this->hasMany(BookingItem::class, 'booking_id'); }
    public function roomType(): BelongsTo { return $this->belongsTo(RoomType::class, 'room_type_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class, 'room_id'); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'booking_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(BookingStatusHistory::class, 'booking_id')->orderBy('changed_at'); }

    /** Bookings that still hold capacity (everything except cancelled). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('booking_status', '!=', 'cancelled');
    }

    /** Spa overlap rule: same day AND (spa_start_time < newEnd) AND (spa_end_time > newStart). */
    public function scopeSpaOverlapping(Builder $q, string $date, string $start, string $end): Builder
    {
        return $q->active()->where('booking_type', 'spa')->whereDate('spa_date', $date)
            ->where('spa_start_time', '<', self::time($end))
            ->where('spa_end_time', '>', self::time($start));
    }

    /** Hotel overlap rule: same room type AND (hotel_checkin_date < newCheckout) AND (hotel_checkout_date > newCheckin). */
    public function scopeHotelOverlapping(Builder $q, int $roomTypeId, string $checkin, string $checkout): Builder
    {
        return $q->active()->where('booking_type', 'hotel')->where('room_type_id', $roomTypeId)
            ->whereDate('hotel_checkin_date', '<', $checkout)
            ->whereDate('hotel_checkout_date', '>', $checkin);
    }

    public function code(): string
    {
        return '#'.($this->booking_type === 'spa' ? 'SPA' : 'HTL').str_pad((string) $this->booking_id, 5, '0', STR_PAD_LEFT);
    }

    /** Change the status (plus any other fields) and save a status history row. */
    public function moveTo(string $status, ?int $by = null, ?string $note = null, array $extra = []): void
    {
        $this->update(['booking_status' => $status] + $extra);
        $this->statusHistory()->create(['status' => $status, 'changed_by' => $by, 'note' => $note]);
    }

    public function depositAmount(): float { return round((float) $this->total_amount * self::DEPOSIT_RATE); }
    /*
     * Money summary. A refunded payment changes its status from "paid" to "refunded", so:
     *   received = paid + refunded  (all money that ever came in)
     *   refunded = money given back
     *   net paid = received − refunded = payments still "paid"
     *   balance  = max(0, total − net paid), and 0 once the booking is cancelled (nothing is due any more)
     * Failed / pending attempts never count – no money was taken.
     */
    public function receivedAmount(): float { return (float) $this->payments->whereIn('payment_status', ['paid', 'refunded'])->sum('amount'); }
    public function refundedAmount(): float { return (float) $this->payments->where('payment_status', 'refunded')->sum('amount'); }
    public function paidAmount(): float { return max(0, $this->receivedAmount() - $this->refundedAmount()); }   // net paid
    public function balanceAmount(): float
    {
        return $this->booking_status === 'cancelled' ? 0.0 : max(0, (float) $this->total_amount - $this->paidAmount());
    }
    public function depositPaid(): bool { return $this->paidAmount() >= $this->depositAmount() - 0.01; }

    /** e.g. "Full Grooming + Nail & Paw Care" or "Garden Suite". */
    public function title(): string
    {
        if ($this->booking_type === 'spa') {
            $names = $this->items->pluck('item_name');
            return $names->isNotEmpty() ? $names->implode(' + ') : 'Spa booking';
        }

        return $this->roomType?->name ?? 'Hotel stay';
    }

    /** All pets of the booking (hotel stays can have several). */
    public function petNames(): string
    {
        $names = $this->pets->pluck('name');
        return $names->isNotEmpty() ? $names->implode(', ') : ($this->pet?->name ?? '—');
    }

    public function durationMinutes(): int
    {
        if ($this->booking_type === 'spa' && $this->spa_start_time && $this->spa_end_time) {
            return (int) Carbon::parse($this->spa_start_time)->diffInMinutes(Carbon::parse($this->spa_end_time));
        }

        return (int) $this->items->sum('duration_minutes');
    }

    public function nights(): int
    {
        return $this->booking_type === 'hotel' && $this->hotel_checkin_date && $this->hotel_checkout_date
            ? (int) $this->hotel_checkin_date->diffInDays($this->hotel_checkout_date) : 0;
    }

    /** Spa: appointment start; hotel: check-in day at 12:00. */
    public function startsAt(): ?Carbon
    {
        if ($this->booking_type === 'spa' && $this->spa_date) {
            return Carbon::parse($this->spa_date->toDateString().' '.$this->spa_start_time);
        }
        if ($this->booking_type === 'hotel' && $this->hotel_checkin_date) {
            return Carbon::parse($this->hotel_checkin_date->toDateString().' 12:00:00');
        }

        return null;
    }

    public function spaTimeLabel(): string
    {
        return Carbon::parse($this->spa_start_time)->format('g:i A').' – '.Carbon::parse($this->spa_end_time)->format('g:i A');
    }

    public function serviceDateLabel(): string
    {
        if ($this->booking_type === 'spa') {
            return $this->spa_date?->format('D j M Y').', '.$this->spaTimeLabel();
        }

        return $this->hotel_checkin_date?->format('j M Y').' → '.$this->hotel_checkout_date?->format('j M Y')
            .' ('.$this->nights().' '.str('night')->plural($this->nights()).')';
    }

    /** The service day for lists/reports (spa date or hotel check-in). */
    public function serviceDate(): ?Carbon
    {
        return $this->booking_type === 'spa' ? $this->spa_date : $this->hotel_checkin_date;
    }

    /** Customer may cancel pending/confirmed bookings before the start; free (deposit refunded) up to 48 h before. */
    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->booking_status, ['pending', 'confirmed'], true) && $this->startsAt()?->isFuture();
    }

    public function freeCancellation(): bool
    {
        return (bool) $this->startsAt()?->gt(now()->addHours(config('shop.free_cancel_hours', 48)));
    }

    /** A pending booking whose deposit was never paid can still be changed in the booking wizard. */
    public function isEditableByCustomer(): bool
    {
        return $this->booking_status === 'pending' && $this->paidAmount() <= 0;
    }
}
