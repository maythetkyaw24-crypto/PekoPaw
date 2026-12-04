<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Flowchart "Order history": Display product orders & bookings → Cancel? Screens 22–24 (tabs). */
class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = in_array($request->tab, ['orders', 'spa', 'hotel'], true) ? $request->tab : 'orders';
        $status = $request->status;

        $orders = $tab === 'orders'
            ? $user->orders()->withCount('items')->with('payments')
                ->when($status, fn ($q) => $q->where('order_status', $status))->latest()->paginate(10)->withQueryString()
            : null;

        $bookings = $tab !== 'orders'
            ? $user->bookings()->where('booking_type', $tab)->with('pets', 'items', 'roomType', 'payments')
                ->when($status, fn ($q) => $q->where('booking_status', $status))->latest()->paginate(10)->withQueryString()
            : null;

        return view('account.history', [
            'tab' => $tab,
            'status' => $status,
            'orders' => $orders,
            'bookings' => $bookings,
            'counts' => [
                'orders' => $user->orders()->count(),
                'spa' => $user->bookings()->where('booking_type', 'spa')->count(),
                'hotel' => $user->bookings()->where('booking_type', 'hotel')->count(),
            ],
        ]);
    }
}
