<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/** Screen 12 – Receipt (and order status) of a product order. */
class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->user_id, 403);

        return view('orders.receipt', [
            'order' => $order->load('items.product', 'items.review', 'statusHistory', 'payments'),
        ]);
    }

    /** Delivered order → customer asks for a return (admin reviews it). */
    public function requestReturn(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->user_id, 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        if ($order->order_status !== 'delivered') {
            return back()->with('error', 'A return can only be requested for a delivered order.');
        }
        $days = (int) \App\Support\Settings::days('auto_complete_days');
        if ($days && $order->delivered_at && $order->delivered_at->lt(now()->subDays($days))) {
            return back()->with('error', "Returns are accepted within $days days of delivery.");
        }

        $order->moveTo('return_requested', $request->user()->user_id, $data['reason']);

        return back()->with('success', 'Return requested. We will review it and let you know.');
    }

    /** v2.2: "I received my order" – handed over to delivery → delivered (the customer confirms, not the courier). */
    public function received(Request $request, Order $order, \App\Services\OrderWorkflow $workflow)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->user_id, 403);
        try {
            $workflow->confirmReceived($order, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Thanks for confirming! Enjoy – you can review your products below.');
    }
}
