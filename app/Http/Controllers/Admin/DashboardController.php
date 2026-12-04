<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductReview;
use App\Models\Room;

class DashboardController extends Controller
{
    public function index()
    {
        $today = today();

        // v2.2 performance: the 7-day revenue chart used 21 SUM queries (3 per day); now ONE query
        // reads the week's paid payments and the split by day / purpose is done here.
        $paidWeek = Payment::query()
            ->leftJoin('bookings', 'bookings.booking_id', '=', 'payments.booking_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.paid_at', '>=', $today->copy()->subDays(6)->startOfDay())
            ->get(['payments.paid_at', 'payments.amount', 'payments.order_id', 'bookings.booking_type']);

        $week = collect(range(6, 0))->map(function ($daysAgo) use ($paidWeek, $today) {
            $day = $today->copy()->subDays($daysAgo)->toDateString();
            $rows = $paidWeek->filter(fn ($p) => $p->paid_at && $p->paid_at->toDateString() === $day);

            return [
                'label' => \Illuminate\Support\Carbon::parse($day)->format('D'),
                'shop' => (float) $rows->whereNotNull('order_id')->sum('amount'),
                'spa' => (float) $rows->where('booking_type', 'spa')->sum('amount'),
                'hotel' => (float) $rows->where('booking_type', 'hotel')->sum('amount'),
            ];
        });
        $maxDay = max(1, $week->max(fn ($d) => $d['shop'] + $d['spa'] + $d['hotel']));

        // Today's spa list (also gives the count and the load – no extra queries)
        $schedule = Booking::with('pet', 'user', 'items')
            ->where('booking_type', 'spa')
            ->whereDate('spa_date', $today)
            ->where('booking_status', '!=', 'cancelled')
            ->get()->sortBy('spa_start_time');
        $spa = config('shop.spa');
        $spaMinutesOpen = \Illuminate\Support\Carbon::parse($spa['open'])->diffInMinutes(\Illuminate\Support\Carbon::parse($spa['close'])) * $spa['stations'];
        $rooms = Room::with('roomType')->orderBy('room_number')->get();
        $alerts = \App\Support\AdminAlerts::counts();   // cached, shared with the sidebar
        $todayOrders = Order::whereDate('created_at', $today)->get(['order_status', 'payment_status']);

        return view('admin.dashboard', [
            'revenueToday' => (float) $paidWeek->filter(fn ($p) => $p->paid_at && $p->paid_at->isSameDay($today))->sum('amount'),
            'ordersToday' => $todayOrders->count(),
            'ordersTodayReady' => $todayOrders->where('payment_status', 'paid')->where('order_status', 'confirmed')->count(),
            'ordersTodayUnpaid' => $todayOrders->whereIn('payment_status', ['unpaid', 'pending', 'failed'])->count(),
            'spaUpcoming' => $schedule->filter(fn ($b) => in_array($b->booking_status, ['pending', 'confirmed'], true))->count(),
            'spaCompleted' => $schedule->filter(fn ($b) => in_array($b->booking_status, ['service_finished', 'completed'], true))->count(),
            'ordersToPack' => Order::where('order_status', 'confirmed')->where('payment_status', 'paid')->count(),
            'spaBooked' => $schedule->count(),
            'spaLoad' => $spaMinutesOpen ? (int) round($schedule->sum(fn ($b) => $b->durationMinutes()) / $spaMinutesOpen * 100) : 0,
            'roomsOccupied' => $rooms->where('status', 'occupied')->count(),
            'roomsTotal' => $rooms->count(),
            'pendingPayments' => $alerts['pendingPayments'],
            'week' => $week,
            'maxDay' => $maxDay,
            'schedule' => $schedule,
            'rooms' => $rooms,
            'recentOrders' => Order::with('user', 'items')->latest()->take(6)->get(),
            'lowStock' => Inventory::with('product')->whereColumn('stock_quantity', '<=', 'reorder_level')->orderBy('stock_quantity')->take(5)->get(),
            'paymentsToVerify' => Payment::with('order.user', 'booking.user')->where('payment_status', 'pending')->whereNotNull('submitted_at')->latest('submitted_at')->take(4)->get(),
            'reviews' => ProductReview::with('user', 'product')->latest()->take(3)->get(),
        ]);
    }

    /** v3: hide the "wrong passwords on your admin account" box on the dashboard. */
    public function securitySeen(\Illuminate\Http\Request $request)
    {
        $request->user()->unreadNotifications()
            ->where('type', \App\Notifications\AccountLocked::class)->update(['read_at' => now()]);

        return back();
    }
}
