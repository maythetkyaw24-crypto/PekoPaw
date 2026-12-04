<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflow;
use App\Support\AdminAlerts;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Flowchart 2 – Admin Order Management (v2.2 delivery workflow – rules live in App\Services\OrderWorkflow).
 *
 *   View orders → Filter by status → Select order → Next step button
 *   Confirmed → Processing → Ready for delivery → Hand over to delivery (provider, tracking, time, note)
 *   → Delivered → Completed | Return requested → Returned / Completed;  Cancel while not yet handed over.
 *   Bulk: "Start processing" / "Mark ready for delivery" for many orders at once.
 *
 * v2.3: pipeline cards with icons, one-click next step in every row (handover opens a small dialog with the
 *   last courier filled in), bulk hand over / mark delivered, and Automation settings (Settings) that remove
 *   most manual status changes.
 */
class OrderController extends Controller
{
    /** Tabs (status filter => label). "active" = everything that still needs work. */
    const TABS = [
        'active' => 'Needs action',
        'pending' => 'Awaiting payment',
        'confirmed' => 'To process',
        'processing' => 'Processing',
        'ready_for_delivery' => 'Ready for delivery',
        'handed_over' => 'Handed over',
        'delivered' => 'Delivered',
        'return_requested' => 'Return requests',
        'completed' => 'Completed',
        'returned' => 'Returned',
        'cancelled' => 'Cancelled',
        'all' => 'All',
    ];
    const ACTIVE = ['confirmed', 'processing', 'ready_for_delivery', 'packed', 'return_requested'];

    public function __construct(private OrderWorkflow $workflow) {}

    public function index(Request $request)
    {
        $this->workflow->sweep(throttled: true);

        $status = array_key_exists($request->get('status'), self::TABS) ? $request->get('status') : 'active';
        $q = trim((string) $request->q);

        $orders = Order::with('user:user_id,name,phone')->withCount('items')
            ->when($status === 'active', fn ($w) => $w->whereIn('order_status', self::ACTIVE))
            ->when(! in_array($status, ['active', 'all'], true), fn ($w) => $w->whereIn('order_status', $this->aliases($status)))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('order_id', (int) ltrim(preg_replace('/\D/', '', $q), '0'))
                ->orWhere('recipient_name', 'like', "%$q%")
                ->orWhere('tracking_number', 'like', "%$q%")))
            ->when($status === 'active', fn ($w) => $w->orderByRaw("CASE order_status WHEN 'return_requested' THEN 0 WHEN 'confirmed' THEN 1 WHEN 'processing' THEN 2 ELSE 3 END"))
            ->latest()->paginate(20)->withQueryString();

        $raw = Order::selectRaw('order_status, count(*) as total')->groupBy('order_status')->pluck('total', 'order_status');
        $counts = collect(array_keys(self::TABS))->mapWithKeys(fn ($k) => [$k => match ($k) {
            'all' => $raw->sum(),
            'active' => collect(self::ACTIVE)->sum(fn ($s) => $raw[$s] ?? 0),
            default => collect($this->aliases($k))->sum(fn ($s) => $raw[$s] ?? 0),
        }]);

        return view('admin.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'status' => $status,
            'tabs' => self::TABS,
            'workflow' => $this->workflow,
            'providers' => config('shop.delivery_providers', []),
            'lastProvider' => $this->lastProvider(),
            'settings' => Settings::all(),
        ]);
    }

    /** v2.3 – Admin → Orders → Automation. */
    public function automation(Request $request)
    {
        $data = $request->validate([
            'auto_process_on_paid' => ['nullable', 'boolean'],
            'handover_from_processing' => ['nullable', 'boolean'],
            'remind_receipt_days' => ['required', 'integer', 'min:0', 'max:30'],
            'auto_deliver_days' => ['required', 'integer', 'min:0', 'max:60'],
            'auto_complete_days' => ['required', 'integer', 'min:0', 'max:60'],
        ]);
        foreach (['auto_process_on_paid', 'handover_from_processing'] as $flag) $data[$flag] = $request->boolean($flag);
        foreach (['remind_receipt_days', 'auto_deliver_days', 'auto_complete_days'] as $n) $data[$n] = (int) $data[$n];
        if ($data['auto_deliver_days'] && $data['remind_receipt_days'] && $data['auto_deliver_days'] <= $data['remind_receipt_days']) {
            return back()->withInput()->with('error', 'Auto-delivered must be later than the receipt reminder (so the customer gets the reminder first).');
        }

        Settings::set($data);
        \Illuminate\Support\Facades\Cache::forget('orders:sweep');   // apply the new rules on the next page load

        // Orders that are paid but still waiting in "To process" start now when the rule was just switched on.
        $started = 0;
        if ($data['auto_process_on_paid']) {
            Order::where('order_status', 'confirmed')->where('payment_status', 'paid')->limit(200)->get()
                ->each(function (Order $o) use (&$started) { $this->workflow->afterPaid($o); $started++; });
            if ($started) AdminAlerts::forget();
        }

        return redirect()->route('admin.orders.index')->with('success', 'Automation saved.'.($started ? " $started paid order(s) moved to Packing." : ''));
    }

    public function show(Order $order)
    {
        $order->load('user', 'items.product', 'payments', 'statusHistory.changer', 'handedOverBy');

        return view('admin.orders.show', [
            'order' => $order,
            'actions' => $this->workflow->allowed($order),
            'primary' => $this->workflow->primary($order),
            'returnReason' => $order->statusHistory->where('status', 'return_requested')->last()?->note,
            'providers' => config('shop.delivery_providers', []),
            'lastProvider' => $this->lastProvider(),
            'settings' => Settings::all(),
        ]);
    }

    public function action(Request $request, Order $order)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(OrderWorkflow::STEPS))],
            'provider' => ['nullable', 'string', 'max:100', 'required_if:action,handover'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'handed_over_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'restock' => ['nullable', 'boolean'],
        ], ['provider.required_if' => 'Enter the delivery provider (courier or rider).']);

        try {
            $order = $this->workflow->run($order, $data['action'], $request->user(), $data);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $done = OrderWorkflow::STEPS[$data['action']]['text'];
        if ($request->boolean('from_list')) {
            return back()->with('success', $order->code().': '.match ($data['action']) {
                'handover' => 'handed over to '.$order->delivery_provider.' – customer notified.',
                default => strtolower($done).' – done.',
            });
        }
        $msg = match ($data['action']) {
            'handover' => 'Handed over to '.$order->delivery_provider.'. The customer was notified – mark it delivered once it arrives.',
            'cancel' => 'Order cancelled, stock returned'.($order->payment_status === 'refunded'
                ? ($order->payments()->where('payment_status', 'refunded')->where('gateway_reference', 'like', 'cs\_%')->exists()
                    ? ' and the card payment refunded through Stripe'
                    : ' and the payment marked for refund (send the money back by hand)')
                : '').'. The customer was notified.',
            default => $done.' – done. Status is now "'.label($order->order_status).'".',
        };

        return redirect()->route('admin.orders.show', $order)->with('success', $msg);
    }

    /** Bulk: start packing / mark ready / hand over (same courier) / mark delivered – each order still checked against the rules. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['process', 'ready', 'handover', 'deliver'])],
            'orders' => ['required', 'array', 'max:100'],
            'orders.*' => ['integer'],
            'provider' => ['nullable', 'string', 'max:100', 'required_if:action,handover'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'handed_over_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['orders.required' => 'Tick at least one order first.', 'provider.required_if' => 'Enter the delivery provider (courier or rider).']);
        if (($data['action'] === 'handover') && count($data['orders']) > 1) $data['tracking_number'] = null;   // one tracking no. per parcel

        $done = 0;
        $skipped = 0;
        foreach (Order::whereIn('order_id', $data['orders'])->get() as $order) {
            try {
                $this->workflow->run($order, $data['action'], $request->user(), $data);
                $done++;
            } catch (\DomainException) {
                $skipped++;
            }
        }
        $text = OrderWorkflow::STEPS[$data['action']]['text'];

        return back()->with($done ? 'success' : 'error', "$text: $done order(s) updated".($skipped ? ", $skipped skipped (not allowed from their current status)." : '.'));
    }

    /** The courier used for the last handover (pre-filled in the handover dialog). */
    private function lastProvider(): ?string
    {
        return Order::whereNotNull('delivery_provider')->whereNotNull('handed_over_at')
            ->latest('handed_over_at')->value('delivery_provider');
    }

    /** Tab filter → stored values (old "packed" / "shipped" rows count as the new steps). */
    private function aliases(string $status): array
    {
        return match ($status) {
            'ready_for_delivery' => ['ready_for_delivery', 'packed'],
            'handed_over' => ['handed_over', 'shipped'],
            default => [$status],
        };
    }
}
