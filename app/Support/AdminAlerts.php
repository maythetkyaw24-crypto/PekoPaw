<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

/**
 * v2.2 – "work waiting for the admin" counters (sidebar numbers + bell).
 * Five COUNT queries used to run on EVERY admin page; now they are cached for 30 seconds and the cache is
 * cleared the moment anything relevant happens (Realtime::toAdmins), so the numbers are both fast and current.
 */
class AdminAlerts
{
    const KEY = 'admin:alerts';

    public static function counts(): array
    {
        return Cache::remember(self::KEY, 30, fn () => [
            'toConfirm' => Booking::where('booking_status', 'pending')->whereHas('payments', fn ($p) => $p->where('payment_status', 'paid'))->count(),
            'ordersToHandle' => Order::where('payment_status', 'paid')->whereIn('order_status', ['confirmed', 'processing', 'ready_for_delivery', 'packed'])->count(),
            'returnRequests' => Order::where('order_status', 'return_requested')->count(),
            'pendingPayments' => Payment::where('payment_status', 'pending')->whereNotNull('submitted_at')->count(),
            'lowStock' => Inventory::whereColumn('stock_quantity', '<=', 'reorder_level')->count(),
            'unlockRequests' => \App\Models\User::whereNotNull('unlock_requested_at')->count(),   // v3 locked accounts asking for help
        ]);
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
