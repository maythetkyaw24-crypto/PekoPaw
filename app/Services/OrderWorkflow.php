<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CustomerNotice;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * v2.2 – the product order workflow in ONE place (admin buttons, bulk actions, customer "I received it",
 * automatic completion). Every step validates the business rules, writes the status history, fills the
 * related fields and notifies the customer – the admin never has to update several fields by hand.
 *
 *   Pending ──(payment verified, automatic)──▶ Confirmed ──▶ Processing ──▶ Ready for delivery
 *     ──▶ [Hand over to delivery: provider, tracking no., date & time, note] ──▶ Handed over to delivery
 *     ──▶ Delivered (admin, or the customer taps "I received my order") ──▶ Completed (admin, or automatically
 *         after N days without a return request)
 *   Cancel: from Pending / Confirmed / Processing / Ready for delivery (stock goes back, paid money is refunded).
 *   Returns: Delivered → Return requested (customer) → Returned (refund) | Completed (rejected).
 *
 * Handing over NEVER marks an order delivered – those are separate steps.
 *
 * v2.3 – less manual work (Admin → Orders → Automation, App\Support\Settings):
 *   - a paid order starts "Processing" by itself (afterPaid)
 *   - "Hand over to delivery" is offered straight from Processing ("Mark ready" stays optional)
 *   - sweep(): reminds the customer to confirm receipt, optionally marks old handovers delivered,
 *     and completes delivered orders after the return window.
 */
class OrderWorkflow
{
    /** step => [from statuses, to status, button text, needs a paid order] */
    const STEPS = [
        'process' => ['from' => ['confirmed'], 'to' => 'processing', 'text' => 'Start processing', 'paid' => true],
        'ready' => ['from' => ['confirmed', 'processing'], 'to' => 'ready_for_delivery', 'text' => 'Mark ready for delivery', 'paid' => true],
        'handover' => ['from' => ['ready_for_delivery', 'packed'], 'to' => 'handed_over', 'text' => 'Hand over to delivery', 'paid' => true],
        'deliver' => ['from' => ['handed_over', 'shipped'], 'to' => 'delivered', 'text' => 'Mark as delivered', 'paid' => true],
        'complete' => ['from' => ['delivered'], 'to' => 'completed', 'text' => 'Complete order (no return)', 'paid' => true],
        'approve_return' => ['from' => ['return_requested'], 'to' => 'returned', 'text' => 'Approve return & refund', 'paid' => true],
        'reject_return' => ['from' => ['return_requested'], 'to' => 'completed', 'text' => 'Reject return – complete order', 'paid' => true],
        'cancel' => ['from' => ['pending', 'confirmed', 'processing', 'ready_for_delivery', 'packed'], 'to' => 'cancelled', 'text' => 'Cancel order', 'paid' => false],
    ];

    /** STEPS with the admin's automation settings applied. */
    public function steps(): array
    {
        $steps = self::STEPS;
        if (Settings::get('handover_from_processing')) {
            array_unshift($steps['handover']['from'], 'processing');
        }

        return $steps;
    }

    /** Steps the admin may take now (in button order). */
    public function allowed(Order $order): array
    {
        return array_filter($this->steps(), fn ($s) => in_array($order->order_status, $s['from'], true)
            && (! $s['paid'] || $order->payment_status === 'paid'));
    }

    /** The one main next step (handover wins over the optional "Mark ready"; cancel / reject are never primary). */
    public function primary(Order $order): ?string
    {
        $steps = array_keys(array_diff_key($this->allowed($order), ['cancel' => 1, 'reject_return' => 1]));

        return in_array('handover', $steps, true) ? 'handover' : ($steps[0] ?? null);
    }

    public function can(Order $order, string $step): bool
    {
        return array_key_exists($step, $this->allowed($order));
    }

    /**
     * Run one step. $input: provider, tracking_number, handed_over_at, note, restock (bool), reason.
     * @throws \DomainException with an admin-friendly message
     */
    public function run(Order $order, string $step, ?User $by, array $input = []): Order
    {
        $steps = $this->steps();
        if (! isset($steps[$step])) throw new \DomainException('Unknown step.');

        return DB::transaction(function () use ($order, $step, $by, $input, $steps) {
            $order = Order::whereKey($order->order_id)->lockForUpdate()->firstOrFail();   // two admins cannot double-run a step
            $s = $steps[$step];
            if ($s['paid'] && $order->payment_status !== 'paid') {
                throw new \DomainException('Only paid orders can move to "'.label($s['to']).'".');
            }
            if (! in_array($order->order_status, $s['from'], true)) {
                throw new \DomainException('"'.$s['text'].'" is not possible while the order is '.strtolower(label($order->order_status)).'.');
            }

            $byId = $by?->user_id;
            $note = trim((string) ($input['note'] ?? '')) ?: null;
            $url = route('account.orders.show', $order);
            $code = $order->code();

            switch ($step) {
                case 'process':
                    $order->moveTo('processing', $byId, $note ?: 'Picking & packing the items');
                    break;

                case 'ready':
                    $order->moveTo('ready_for_delivery', $byId, $note ?: 'Packed – ready for delivery');
                    break;

                case 'handover':
                    $provider = trim((string) ($input['provider'] ?? ''));
                    if ($provider === '') throw new \DomainException('Enter the delivery provider (courier or rider).');
                    // The form sends minutes only (datetime-local): "this minute" means now, and a time in the
                    // same minute as the order is clamped to the order time instead of being rejected.
                    $at = ! empty($input['handed_over_at']) ? Carbon::parse($input['handed_over_at']) : now();
                    if ($at->format('Y-m-d H:i') === now()->format('Y-m-d H:i')) $at = now();
                    if ($at->gt(now()->addMinutes(10))) throw new \DomainException('The handover time cannot be in the future.');
                    if ($at->lt($order->created_at->copy()->startOfMinute())) throw new \DomainException('The handover time cannot be before the order was placed.');
                    if ($at->lt($order->created_at)) $at = $order->created_at->copy();
                    $tracking = trim((string) ($input['tracking_number'] ?? '')) ?: null;

                    $order->moveTo('handed_over', $byId, 'Handed over to '.$provider.($tracking ? ' · tracking '.$tracking : '').($note ? ' · '.$note : ''), [
                        'delivery_provider' => $provider,
                        'tracking_number' => $tracking,
                        'handed_over_at' => $at,
                        'handed_over_by' => $byId,
                        'delivery_note' => $note,
                    ]);
                    $order->user->notify(new CustomerNotice(
                        'Order '.$code.' is on its way',
                        'We handed your order to '.$provider.' on '.$at->format('j M, g:i A').'.'
                            .($tracking ? ' Tracking number: '.$tracking.'.' : '')
                            .($note ? ' Note: '.$note : ''),
                        $url));
                    break;

                case 'deliver':
                    $order->moveTo('delivered', $byId, $note ?: 'Delivered to customer', ['delivered_at' => now()]);
                    $order->user->notify(new CustomerNotice('Order '.$code.' delivered',
                        $this->returnText(), $url));
                    break;

                case 'complete':
                case 'reject_return':
                    $order->moveTo('completed', $byId, $note ?: ($step === 'reject_return' ? 'Return request rejected' : 'Order completed'));
                    $order->user->notify(new CustomerNotice('Order '.$code.' completed',
                        $step === 'reject_return'
                            ? 'Your return request was not approved.'.($note ? ' '.$note : '')
                            : 'Thank you for shopping with us! You can now review your products.', $url));
                    break;

                case 'approve_return':
                    app(RefundService::class)->refundPaid($order->payments());   // Stripe → real refund first
                    if (! empty($input['restock'])) $this->restock($order);
                    $order->moveTo('returned', $byId, $note ?: 'Return approved, refund processed', ['payment_status' => 'refunded']);
                    $order->user->notify(new CustomerNotice('Refund for order '.$code,
                        'Your return was approved and '.ks($order->total_amount).' will be refunded.', $url));
                    break;

                case 'cancel':
                    $wasPaid = $order->payment_status === 'paid';
                    $this->restock($order);   // stock was reserved when the order was placed
                    $order->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
                    if ($wasPaid) app(RefundService::class)->refundPaid($order->payments());   // Stripe → real refund first
                    $reason = $note ?: ($by && $by->isAdmin() ? 'Cancelled by Peko Paw' : 'Cancelled');
                    $order->moveTo('cancelled', $byId, $reason, ['payment_status' => $wasPaid ? 'refunded' : ($order->payment_status === 'unpaid' ? 'unpaid' : 'failed')]);
                    $order->user->notify(new CustomerNotice('Order '.$code.' cancelled',
                        $reason.'.'.($wasPaid ? ' Your payment of '.ks($order->total_amount).' will be refunded.' : ''), $url));
                    break;
            }

            return $order->refresh();
        });
    }

    /** "Something wrong? You can request a return within N days." (no window when auto-complete is off) */
    public function returnText(): string
    {
        $days = Settings::days('auto_complete_days');

        return 'Enjoy! Something wrong? You can request a return'.($days ? ' within '.$days.' day'.($days > 1 ? 's' : '') : '').'. You can also review your products.';
    }

    /**
     * v2.3 – called right after an order's payment is verified (admin approves a transfer or a card payment succeeds).
     * With "auto_process_on_paid" on, the order skips the "To process" queue and starts Processing by itself.
     */
    public function afterPaid(Order $order): void
    {
        if (! Settings::get('auto_process_on_paid')) return;
        $order->refresh();
        if ($order->order_status === 'confirmed' && $order->payment_status === 'paid') {
            $order->moveTo('processing', null, 'Started automatically – payment verified');
        }
    }

    /**
     * v2.3 – all time-based automation in one call (scheduler every hour + throttled when an admin opens Orders).
     * @return array{reminded:int, delivered:int, completed:int}
     */
    public function sweep(bool $throttled = false): array
    {
        if ($throttled && ! Cache::add('orders:sweep', 1, now()->addMinutes(10))) {
            return ['reminded' => 0, 'delivered' => 0, 'completed' => 0];
        }

        return [
            'reminded' => $this->remindReceipt(),
            'delivered' => $this->autoDeliver(),
            'completed' => $this->autoComplete(),
        ];
    }

    /** Ask the customer "Did your order arrive?" once, N days after the handover. */
    public function remindReceipt(): int
    {
        $days = Settings::days('remind_receipt_days');
        if (! $days) return 0;
        $done = 0;
        Order::with('user')->whereIn('order_status', ['handed_over', 'shipped'])->whereNull('receipt_reminded_at')
            ->whereNotNull('handed_over_at')->where('handed_over_at', '<=', now()->subDays($days))->limit(100)->get()
            ->each(function (Order $o) use (&$done) {
                $o->update(['receipt_reminded_at' => now()]);
                $o->user?->notify(new CustomerNotice('Did order '.$o->code().' arrive?',
                    'Your order was handed to '.($o->delivery_provider ?: 'our delivery partner').' on '.$o->handed_over_at->format('j M').'. '
                    .'If you have it, tap "I received my order" on the order page. Not arrived yet? Reply via Contact and we will check.',
                    route('account.orders.show', $o)));
                $done++;
            });

        return $done;
    }

    /** Optional (off by default): mark an order delivered N days after the handover if the customer did not confirm. */
    public function autoDeliver(): int
    {
        $days = Settings::days('auto_deliver_days');
        if (! $days) return 0;
        $done = 0;
        Order::with('user')->whereIn('order_status', ['handed_over', 'shipped'])
            ->where(fn ($w) => $w->where('handed_over_at', '<=', now()->subDays($days))
                ->orWhere(fn ($x) => $x->whereNull('handed_over_at')->where('updated_at', '<=', now()->subDays($days))))
            ->limit(100)->get()
            ->each(function (Order $o) use ($days, &$done) {
                DB::transaction(function () use ($o, $days) {
                    $o->moveTo('delivered', null, "Marked delivered automatically – $days days after handover, customer did not report a problem", ['delivered_at' => now()]);
                    $o->user?->notify(new CustomerNotice('Order '.$o->code().' delivered', $this->returnText(), route('account.orders.show', $o)));
                });
                $done++;
            });

        return $done;
    }

    /** Customer taps "I received my order" (only after it was handed over to delivery). */
    public function confirmReceived(Order $order, User $customer): Order
    {
        return DB::transaction(function () use ($order, $customer) {
            $order = Order::whereKey($order->order_id)->lockForUpdate()->firstOrFail();
            if ((int) $order->user_id !== (int) $customer->user_id) throw new \DomainException('Not your order.');
            if (! in_array($order->order_status, ['handed_over', 'shipped'], true)) {
                throw new \DomainException('You can confirm delivery once the order is on its way.');
            }
            $order->moveTo('delivered', $customer->user_id, 'Customer confirmed the delivery', ['delivered_at' => now()]);

            return $order->refresh();
        });
    }

    /**
     * Delivered orders without a return request become Completed after N days (closes the return window).
     * Runs from the scheduler (routes/console.php) and – throttled – when an admin opens Orders,
     * so it also works on a PC where the scheduler is not running.
     */
    public function autoComplete(bool $throttled = false): int
    {
        if ($throttled && ! Cache::add('orders:auto-complete', 1, now()->addMinutes(10))) return 0;

        $days = Settings::days('auto_complete_days');
        if (! $days) return 0;
        $done = 0;
        Order::where('order_status', 'delivered')->whereNotNull('delivered_at')
            ->where('delivered_at', '<=', now()->subDays($days))->limit(100)->get()
            ->each(function (Order $o) use ($days, &$done) {
                DB::transaction(function () use ($o, $days) {
                    $o->moveTo('completed', null, "Completed automatically – no return requested within $days days");
                    $o->user?->notify(new CustomerNotice('Order '.$o->code().' completed',
                        'Thank you for shopping with us! You can now review your products.', route('account.orders.show', $o)));
                });
                $done++;
            });

        return $done;
    }

    private function restock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id) {
                Inventory::where('product_id', $item->product_id)->increment('stock_quantity', $item->quantity);
            }
        }
    }
}
