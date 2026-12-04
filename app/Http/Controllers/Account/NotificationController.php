<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Customer notices sent by the admin (order shipped, booking confirmed, payment reminder, ...). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->paginate(15);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('account.notifications', ['notifications' => $notifications]);
    }

    /** Bell dropdown → "Mark all read". */
    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
