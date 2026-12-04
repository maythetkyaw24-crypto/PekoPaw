<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * v2.3.1 – an admin account only ever sees the admin panel.
 * Any customer page (home, shop, cart, profile, bookings …) opened while signed in as admin
 * is sent to the admin dashboard. Only the shared routes the admin panel itself needs are allowed.
 */
class AdminStaysInAdmin
{
    /** Route names an admin may use outside /admin (logout, payment screenshots, QR images, live updates, password reset). */
    const ALLOWED = ['logout', 'pay.proof', 'payment-methods.qr', 'realtime.poll', 'realtime.stream', 'password.reset', 'password.update'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) return $next($request);

        $name = (string) $request->route()?->getName();
        if (str_starts_with($name, 'admin.') || in_array($name, self::ALLOWED, true) || $request->is('up')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Admin accounts use the admin panel only.', 'redirect' => route('admin.dashboard')], 403);
        }

        return redirect()->route('admin.dashboard');
    }
}
