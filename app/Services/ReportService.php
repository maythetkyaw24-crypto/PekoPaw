<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Flowchart 5 – View Reports
 * Report type (Sales / Order / Booking / Inventory / Payment) → Date range → Summary period (Daily / Monthly / Yearly)
 * → Load report data → Data available? → Charts & tables → Export (PDF / Excel)
 *
 * Grouping is done in PHP so it works the same on MySQL, MariaDB, TiDB and SQLite.
 */
class ReportService
{
    const TYPES = [
        'sales' => 'Sales Report – Product Sales & Revenue',
        'orders' => 'Order Report – Order Count & Status',
        'bookings' => 'Booking Report – Spa & Hotel Bookings and Service Status',
        'inventory' => 'Inventory Report – Stock Level & Low Stock',
        'payments' => 'Payment Report – Deposit & Remaining Payments',
    ];

    const PERIODS = ['daily' => 'Daily', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];

    public function build(string $type, Carbon $from, Carbon $to, string $period): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        $report = match ($type) {
            'sales' => $this->sales($from, $to, $period),
            'orders' => $this->orders($from, $to, $period),
            'bookings' => $this->bookings($from, $to, $period),
            'inventory' => $this->inventory($from, $to, $period),
            'payments' => $this->payments($from, $to, $period),
        };

        return $report + [
            'type' => $type,
            'title' => self::TYPES[$type],
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'hasData' => count($report['rows']) > 0,
        ];
    }

    // ------------------------------------------------------------------ reports

    private function sales(Carbon $from, Carbon $to, string $period): array
    {
        $items = OrderItem::with('order')
            ->whereHas('order', fn ($o) => $o->where('payment_status', 'paid')
                ->whereNotIn('order_status', ['cancelled', 'returned'])
                ->whereBetween('created_at', [$from, $to]))
            ->get();

        $groups = $this->group($items, fn ($i) => $i->order->created_at, $period);
        $rows = $groups->map(fn ($g, $key) => [
            $this->label($key, $period),
            $g->pluck('order_id')->unique()->count(),
            (int) $g->sum('quantity'),
            ks($g->sum('line_total')),
        ])->values()->all();

        $top = $items->groupBy('product_name')->map(fn ($g, $name) => [$name, (int) $g->sum('quantity'), (float) $g->sum('line_total')])
            ->sortByDesc(2)->take(10)->map(fn ($r) => [$r[0], $r[1], ks($r[2])])->values()->all();

        return [
            'columns' => ['Period', 'Orders', 'Items sold', 'Revenue'],
            'rows' => $rows,
            'chart' => $groups->map(fn ($g) => (float) $g->sum('line_total'))->all(),
            'chartLabel' => 'Revenue (Ks)',
            'summary' => [
                'Revenue' => ks($items->sum('line_total')),
                'Orders' => $items->pluck('order_id')->unique()->count(),
                'Items sold' => (int) $items->sum('quantity'),
            ],
            'breakdownTitle' => 'Top Revenue Sources',
            'breakdownMoney' => true,
            'breakdown' => $this->topWithOther($items->groupBy('product_name')->map(fn ($g) => (float) $g->sum('line_total'))),
            'extraTitle' => 'Top selling products',
            'extraColumns' => ['Product', 'Qty sold', 'Revenue'],
            'extraRows' => $top,
        ];
    }

    private function orders(Carbon $from, Carbon $to, string $period): array
    {
        $orders = Order::whereBetween('created_at', [$from, $to])->get();
        $groups = $this->group($orders, fn ($o) => $o->created_at, $period);

        $bucket = fn ($g, array $statuses) => $g->whereIn('order_status', $statuses)->count();
        $rows = $groups->map(fn ($g, $key) => [
            $this->label($key, $period),
            $g->count(),
            $bucket($g, ['pending', 'confirmed']),
            $bucket($g, ['processing', 'ready_for_delivery', 'handed_over', 'packed', 'shipped']),
            $bucket($g, ['delivered', 'completed']),
            $bucket($g, ['return_requested', 'returned', 'cancelled']),
        ])->values()->all();

        $byStatus = collect(Order::STATUSES)->map(fn ($s) => [label($s), $orders->where('order_status', $s)->count()])
            ->filter(fn ($r) => $r[1] > 0)->values()->all();

        return [
            'columns' => ['Period', 'Total', 'New / confirmed', 'Processing / out for delivery', 'Delivered / completed', 'Returned / cancelled'],
            'rows' => $rows,
            'chart' => $groups->map->count()->all(),
            'chartLabel' => 'Number of orders',
            'summary' => [
                'Orders' => $orders->count(),
                'Paid' => $orders->where('payment_status', 'paid')->count(),
                'Completed' => $orders->whereIn('order_status', ['delivered', 'completed'])->count(),
            ],
            'breakdownTitle' => 'Orders by Status',
            'breakdownMoney' => false,
            'breakdown' => $this->topWithOther(collect($byStatus)->mapWithKeys(fn ($r) => [$r[0] => $r[1]])),
            'extraTitle' => 'Orders by status',
            'extraColumns' => ['Status', 'Orders'],
            'extraRows' => $byStatus,
        ];
    }

    private function bookings(Carbon $from, Carbon $to, string $period): array
    {
        // Grouped by the service date (spa appointment date / hotel check-in date).
        $bookings = Booking::with('roomType')->get()
            ->map(function ($b) {
                $b->service_date = $b->serviceDate();
                return $b;
            })
            ->filter(fn ($b) => $b->service_date && $b->service_date->between($from, $to));

        $groups = $this->group($bookings, fn ($b) => $b->service_date, $period);
        $rows = $groups->map(fn ($g, $key) => [
            $this->label($key, $period),
            $g->count(),
            $g->where('booking_type', 'spa')->count(),
            $g->where('booking_type', 'hotel')->count(),
            $g->where('booking_status', 'completed')->count(),
            $g->where('booking_status', 'cancelled')->count(),
            ks($g->where('booking_status', '!=', 'cancelled')->sum('total_amount')),
        ])->values()->all();

        $byStatus = collect(Booking::STATUSES)->map(fn ($s) => [
            label($s),
            $bookings->where('booking_status', $s)->where('booking_type', 'spa')->count(),
            $bookings->where('booking_status', $s)->where('booking_type', 'hotel')->count(),
        ])->filter(fn ($r) => $r[1] + $r[2] > 0)->values()->all();

        return [
            'columns' => ['Period', 'Bookings', 'Spa', 'Hotel', 'Completed', 'Cancelled', 'Booking value'],
            'rows' => $rows,
            'chart' => $groups->map->count()->all(),
            'chartLabel' => 'Number of bookings',
            'summary' => [
                'Bookings' => $bookings->count(),
                'Spa / Hotel' => $bookings->where('booking_type', 'spa')->count().' / '.$bookings->where('booking_type', 'hotel')->count(),
                'Completed' => $bookings->where('booking_status', 'completed')->count(),
            ],
            'breakdownTitle' => 'Bookings by Service',
            'breakdownMoney' => false,
            'breakdown' => array_filter([
                'Spa bookings' => $bookings->where('booking_type', 'spa')->count(),
                'Pet hotel stays' => $bookings->where('booking_type', 'hotel')->count(),
            ]),
            'extraTitle' => 'Service status',
            'extraColumns' => ['Status', 'Spa', 'Hotel'],
            'extraRows' => $byStatus,
        ];
    }

    private function inventory(Carbon $from, Carbon $to, string $period): array
    {
        $sold = OrderItem::with('order')
            ->whereNotNull('product_id')
            ->whereHas('order', fn ($o) => $o->where('payment_status', 'paid')->whereBetween('created_at', [$from, $to]))
            ->get();

        $groups = $this->group($sold, fn ($i) => $i->order->created_at, $period);
        $rows = $groups->map(fn ($g, $key) => [$this->label($key, $period), (int) $g->sum('quantity'), $g->pluck('product_id')->unique()->count()])
            ->values()->all();

        $soldBy = $sold->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'));
        $products = Product::with('inventory', 'category')->orderBy('name')->get();
        $stock = $products->sortBy(fn ($p) => $p->inventory?->stock_quantity ?? 0)->map(fn ($p) => [
            $p->name,
            $p->category->name,
            $p->inventory->stock_quantity ?? 0,
            $p->inventory->reorder_level ?? 0,
            $soldBy[$p->product_id] ?? 0,
            ($p->inventory && $p->inventory->isLow()) ? 'LOW STOCK' : 'OK',
        ])->values()->all();

        return [
            'columns' => ['Period', 'Units sold', 'Products sold'],
            'rows' => $rows ?: ($products->isNotEmpty() ? [['No sales in this range', 0, 0]] : []),
            'chart' => $groups->map(fn ($g) => (int) $g->sum('quantity'))->all(),
            'chartLabel' => 'Units sold',
            'summary' => [
                'Products' => $products->count(),
                'Low stock' => $products->filter(fn ($p) => $p->inventory && $p->inventory->isLow())->count(),
                'Units in stock' => (int) $products->sum(fn ($p) => $p->inventory->stock_quantity ?? 0),
            ],
            'breakdownTitle' => 'Top Selling Products (units)',
            'breakdownMoney' => false,
            'breakdown' => $this->topWithOther($sold->groupBy(fn ($i) => $i->product_name)->map(fn ($g) => (int) $g->sum('quantity'))),
            'extraTitle' => 'Stock level (lowest first)',
            'extraColumns' => ['Product', 'Category', 'In stock', 'Reorder level', 'Sold in range', 'Status'],
            'extraRows' => $stock,
        ];
    }

    private function payments(Carbon $from, Carbon $to, string $period): array
    {
        $all = Payment::with('booking')->where('payment_status', 'paid')->get();

        // The first paid payment of a booking is its 30% deposit; later ones are the remaining 70%.
        $firstOfBooking = $all->whereNotNull('booking_id')->sortBy('paid_at')->groupBy('booking_id')->map(fn ($g) => $g->first()->payment_id);
        $kind = fn ($p) => $p->order_id ? 'shop' : ($firstOfBooking[$p->booking_id] === $p->payment_id ? 'deposit' : 'remaining');

        $paid = $all->filter(fn ($p) => $p->paid_at && $p->paid_at->between($from, $to));
        $groups = $this->group($paid, fn ($p) => $p->paid_at, $period);

        $sum = fn ($g, $k) => (float) $g->filter(fn ($p) => $kind($p) === $k)->sum('amount');
        $rows = $groups->map(fn ($g, $key) => [
            $this->label($key, $period),
            ks($sum($g, 'shop')),
            ks($sum($g, 'deposit')),
            ks($sum($g, 'remaining')),
            ks($g->sum('amount')),
        ])->values()->all();

        $byMethod = $paid->groupBy('payment_method')->map(fn ($g, $m) => [$m, $g->count(), ks($g->sum('amount'))])->values()->all();

        return [
            'columns' => ['Period', 'Shop orders', 'Deposits (30%)', 'Remaining (70%)', 'Total received'],
            'rows' => $rows,
            'chart' => $groups->map(fn ($g) => (float) $g->sum('amount'))->all(),
            'chartLabel' => 'Money received (Ks)',
            'summary' => [
                'Total received' => ks($paid->sum('amount')),
                'Deposits' => ks($sum($paid, 'deposit')),
                'Remaining' => ks($sum($paid, 'remaining')),
                'Waiting to verify' => Payment::where('payment_status', 'pending')->count(),
            ],
            'breakdownTitle' => 'Money Received by Type',
            'breakdownMoney' => true,
            'breakdown' => array_filter([
                'Shop orders' => $sum($paid, 'shop'),
                'Deposits (30%)' => $sum($paid, 'deposit'),
                'Remaining (70%)' => $sum($paid, 'remaining'),
            ]),
            'extraTitle' => 'Received by payment method',
            'extraColumns' => ['Method', 'Payments', 'Amount'],
            'extraRows' => $byMethod,
        ];
    }

    // ------------------------------------------------------------------ overview cards

    /** One quick figure per report type for the selector cards (same rules as the full reports). */
    public function overview(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        $revenue = fn (Carbon $a, Carbon $b) => (float) OrderItem::whereHas('order', fn ($o) => $o->where('payment_status', 'paid')
            ->whereNotIn('order_status', ['cancelled', 'returned'])
            ->whereBetween('created_at', [$a, $b]))->sum('line_total');

        // Compare with the previous range of the same length.
        $days = (int) abs($from->diffInDays($to)) + 1;
        $now = $revenue($from, $to);
        $before = $revenue($from->copy()->subDays($days), $from->copy()->subSecond());
        $change = $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

        $completed = Booking::where('booking_status', 'completed')->get()
            ->filter(fn ($b) => ($d = $b->serviceDate()) && $d->between($from, $to))->count();

        $low = Product::with('inventory')->get()->filter(fn ($p) => $p->inventory && $p->inventory->isLow())->count();

        return [
            'sales' => ['value' => ks($now), 'change' => $change],
            'orders' => ['value' => number_format(Order::whereBetween('created_at', [$from, $to])->count()).' orders'],
            'bookings' => ['value' => number_format($completed).' completed'],
            'inventory' => ['value' => $low.' low-stock '.($low === 1 ? 'alert' : 'alerts')],
            'payments' => ['value' => ks(Payment::where('payment_status', 'paid')->whereBetween('paid_at', [$from, $to])->sum('amount')).' received'],
        ];
    }

    // ------------------------------------------------------------------ helpers

    /** Biggest 4 entries, everything else summed into "Other". */
    private function topWithOther(Collection $values): array
    {
        $sorted = $values->filter(fn ($v) => $v > 0)->sortDesc();
        $top = $sorted->take(4)->all();
        $rest = $sorted->slice(4)->sum();

        return $rest > 0 ? $top + ['Other' => $rest] : $top;
    }

    private function group(Collection $items, callable $date, string $period): Collection
    {
        $format = ['daily' => 'Y-m-d', 'monthly' => 'Y-m', 'yearly' => 'Y'][$period];

        return $items->groupBy(fn ($i) => Carbon::parse($date($i))->format($format))->sortKeys();
    }

    private function label(string $key, string $period): string
    {
        return match ($period) {
            'daily' => Carbon::parse($key)->format('D j M Y'),
            'monthly' => Carbon::parse($key.'-01')->format('F Y'),
            default => $key,
        };
    }
}
