<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\CustomerNotice;
use Illuminate\Http\Request;

/**
 * Flowchart 4 – User and Pet Management
 * View User List → Search by name, email or phone → User found? No → "User not found" → search again
 * Yes → View profile, addresses and pets → Action?
 *   Account → Active? Yes → Deactivate | No → Activate → Save status & notify user
 *   Pet     → Select pet → View pet details & booking history (view only)
 *   Finish  → Finish user support
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('pets', 'orders', 'bookings')
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->status === 'locked', fn ($q) => $q->where(fn ($w) => $w->where('locked_until', '>', now())
                ->orWhereNotNull('unlock_requested_at'))->orderByDesc('unlock_requested_at'))
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")
                ->orWhere('email', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'notFound' => $request->filled('q') && $users->total() === 0,
        ]);
    }

    public function show(User $user)
    {
        return view('admin.users.show', [
            'user' => $user->load('pets.animalCategory', 'addresses'),
            'orders' => $user->orders()->latest()->take(10)->get(),
            'bookings' => $user->bookings()->with('pet', 'roomType')->latest()->take(10)->get(),
        ]);
    }

    /** Account Active? Yes → Deactivate, No → Activate → Save Account Status & Notify User. */
    public function toggleActive(Request $request, User $user)
    {
        if ((int) $user->user_id === (int) $request->user()->user_id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        if ($user->isAdmin() && ! $request->user()->isAdmin()) {
            return back()->with('error', 'Only an admin can change another admin account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $user->notify(new CustomerNotice(
            $user->is_active ? 'Your account was activated' : 'Your account was deactivated',
            $user->is_active
                ? 'Welcome back! You can log in and book again.'
                : 'Your account has been deactivated. Please contact Peko Paw for help.',
            null,
        ));

        return back()->with('success', $user->name.' is now '.($user->is_active ? 'active' : 'inactive').'. The user was notified.');
    }

    /**
     * v3 – Unlock an account locked after 3 wrong passwords (or answer an unlock request).
     * Unlocking only lets the person TRY again – they still need their own password (or "Forgot password").
     * Check who is asking first: call the phone number saved on the account.
     */
    public function unlock(Request $request, User $user)
    {
        if ((int) $user->user_id === (int) $request->user()->user_id) {
            return back()->with('error', 'You cannot unlock your own account here.');
        }
        $user->clearLock();
        \App\Support\AdminAlerts::forget();

        $user->notify(new CustomerNotice(
            'Your account was unlocked',
            'Our team unlocked your account. You can sign in again – if you forgot your password, use "Forgot password?".',
            route('login'),
        ));

        return back()->with('success', $user->name.' can sign in again. The user was notified.');
    }

    /** Pet → Select Pet → View Pet Details & Booking History (admin can only view). */
    public function pet(User $user, Pet $pet)
    {
        abort_unless((int) $pet->user_id === (int) $user->user_id, 404);

        return view('admin.users.pet', [
            'user' => $user,
            'pet' => $pet->load('animalCategory'),
            'bookings' => $pet->bookings()->with('roomType', 'room', 'payments')->latest()->get(),
        ]);
    }
}
