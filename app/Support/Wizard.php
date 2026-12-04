<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\RoomType;

/**
 * Step indicators for the three booking / buying wizards.
 * Completed (earlier) steps are links so the customer can go back and change a choice;
 * the current and later steps are never links – forward navigation only happens by finishing a step
 * (each step's controller also re-checks that the previous steps are complete).
 *
 * Returns ['steps' => [...labels], 'step' => current (1-based), 'stepLinks' => [index => url]].
 */
class Wizard
{
    const SHOP = ['Cart', 'Order & invoice', 'Delivery address', 'Payment', 'Receipt'];
    const SPA = ['Select pet', 'Packages & services', 'Date & time', '30% deposit', 'Token'];
    const HOTEL = ['Room type', 'Pet & stay dates', '30% deposit', 'Token'];

    /** Shop checkout. Once the order is placed ($placed) the cart steps are locked. */
    public static function shop(int $current, bool $placed = false): array
    {
        $urls = $placed ? [] : [route('cart.index'), route('checkout.invoice'), route('checkout.address'), route('checkout.payment')];

        return self::make(self::SHOP, $current, $urls);
    }

    /** Spa booking. With $booking (unpaid, pending) the earlier steps reopen the wizard to change that booking. */
    public static function spa(int $current, ?Booking $booking = null): array
    {
        $edit = $booking && $booking->isEditableByCustomer() ? ['modify' => $booking->booking_id] : null;
        $urls = ($booking && ! $edit) ? [] : [
            route('spa.pet', $edit ?? []),
            route('spa.services', $edit ?? []),
            route('spa.datetime', $edit ?? []),
        ];

        return self::make(self::SPA, $current, $urls);
    }

    /** Hotel booking. */
    public static function hotel(int $current, ?RoomType $type = null, ?Booking $booking = null): array
    {
        $edit = $booking && $booking->isEditableByCustomer() ? ['modify' => $booking->booking_id] : null;
        $type ??= $booking?->roomType;
        $urls = ($booking && ! $edit) ? [] : [
            route('hotel.index', $edit ?? []),
            $type ? route('hotel.stay', [$type] + ($edit ?? [])) : null,
        ];

        return self::make(self::HOTEL, $current, $urls);
    }

    private static function make(array $labels, int $current, array $urls): array
    {
        $links = [];
        foreach ($urls as $i => $url) {
            if ($url && $i + 1 < $current) $links[$i] = $url;   // only steps BEFORE the current one
        }

        return ['steps' => $labels, 'step' => $current, 'stepLinks' => $links];
    }
}
