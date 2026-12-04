<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Screen 03 – User dashboard (hub for shop, spa, hotel, bookings, pets and account). */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $upcoming = $user->bookings()
            ->with('pets', 'items', 'roomType', 'payments')
            ->whereIn('booking_status', ['pending', 'confirmed', 'checked_in', 'service_finished'])
            ->get()
            ->filter(fn ($b) => $b->startsAt() && $b->startsAt()->gte(today()))
            ->sortBy(fn ($b) => $b->startsAt())
            ->take(3);

        return view('account.dashboard', [
            'user' => $user,
            'upcoming' => $upcoming,
            'pets' => $user->pets()->with('animalCategory')->orderBy('name')->get(),
            'orders' => $user->orders()->withCount('items')->latest()->take(3)->get(),
        ]);
    }
}
