@extends('layouts.admin')
@section('title', 'Dashboard')

@section('topbar')
    <h1>Dashboard</h1>
    <p>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }} · {{ now()->format('M j, Y') }}</p>
@endsection

@section('top-actions')
    @include('admin.partials.token-check')
@endsection

@section('content')
@php
    $rawStep = max(1, $maxDay / 4);
    $mag = 10 ** floor(log10($rawStep));
    $step = $mag * 10;
    foreach ([1, 2, 2.5, 5, 10] as $m) {
        if ($rawStep <= $m * $mag) { $step = $m * $mag; break; }
    }
    $yMax = $step * max(1, ceil($maxDay / $step));
    $short = function ($v) {
        if ($v >= 1000000) return rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.').'M';
        if ($v >= 1000) return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'k';
        return (string) round($v);
    };
    $ticks = [];
    for ($v = 0; $v <= $yMax + 0.0001; $v += $step) { $ticks[] = $v; }

    $spaCfg = config('shop.spa');
    $openAt = today()->setTimeFromTimeString($spaCfg['open']);
    $closeAt = today()->setTimeFromTimeString($spaCfg['close']);
    $spanMin = max(60, $openAt->diffInMinutes($closeAt));
    $hourMarks = [];
    for ($t = $openAt->copy(); $t->lte($closeAt); $t->addHour()) {
        $hourMarks[] = ['label' => $t->format('g A'), 'top' => $openAt->diffInMinutes($t) / $spanMin * 100];
    }
    $laneEnds = [];
    $spaBlocks = [];
    foreach ($schedule as $b) {
        $s = $openAt->diffInMinutes(today()->setTimeFromTimeString($b->spa_start_time), false);
        $e = $openAt->diffInMinutes(today()->setTimeFromTimeString($b->spa_end_time), false);
        $lane = null;
        foreach ($laneEnds as $i => $end) { if ($end <= $s) { $lane = $i; break; } }
        if ($lane === null) { $lane = count($laneEnds); }
        $laneEnds[$lane] = $e;
        $spaBlocks[] = ['b' => $b, 'lane' => $lane, 'top' => max(0, $s / $spanMin * 100), 'height' => max(4, ($e - $s) / $spanMin * 100)];
    }
    $laneCount = max(1, count($laneEnds));
    $nowTop = now()->between($openAt, $closeAt) ? $openAt->diffInMinutes(now()) / $spanMin * 100 : null;
@endphp

<div class="dashboard-page db-page" data-live="admin-dashboard">
    {{-- v3: someone typed wrong passwords for THIS admin account (from the AccountLocked notices) --}}
    @php $lockNotices = auth()->user()->unreadNotifications()->where('type', \App\Notifications\AccountLocked::class)->latest()->take(3)->get(); @endphp
    @if ($lockNotices->isNotEmpty())
        <div class="sec-alert" role="alert">
            <b>🔒 Wrong passwords were typed for your admin account</b>
            <ul>
                @foreach ($lockNotices as $n)
                    <li>{{ $n->created_at->format('j M, g:i A') }} – locked after {{ config('shop.security.max_attempts') }} wrong passwords @if (! empty($n->data['ip']))· IP {{ $n->data['ip'] }}@endif</li>
                @endforeach
            </ul>
            <p>Was it you? Then just hide this. If not, change your password now.</p>
            <div class="sec-actions">
                <a class="btn btn-coral btn-sm" href="{{ route('admin.profile', ['tab' => 'security']) }}">Change password</a>
                <form method="POST" action="{{ route('admin.security.seen') }}">@csrf<button class="btn btn-light btn-sm" type="submit">It was me – hide</button></form>
            </div>
        </div>
    @endif
    <div class="db-notice">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
        <span><b>{{ $ordersToPack }}</b> paid order{{ $ordersToPack === 1 ? '' : 's' }} to process, <b>{{ $pendingPayments }}</b> payment{{ $pendingPayments === 1 ? '' : 's' }} to verify, and <b>{{ $schedule->count() }}</b> spa appointment{{ $schedule->count() === 1 ? '' : 's' }} today.</span>
        <a class="notice-btn" href="{{ route('admin.payments.index') }}">Verify Payments</a>
    </div>

    <section class="db-kpis">
        <article class="db-kpi">
            <div class="db-kpi-head"><span>Today's Revenue</span><i class="kpi-icon k-green"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg></i></div>
            <strong>{{ ks($revenueToday) }}</strong>
            <small>From confirmed payments</small>
        </article>
        <article class="db-kpi">
            <div class="db-kpi-head"><span>Today's Shop Orders</span><i class="kpi-icon k-rose"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 8V6a6 6 0 0 1 12 0v2M3 8h18l-1 13H4z"/></svg></i></div>
            <strong>{{ $ordersToday }} {{ \Illuminate\Support\Str::plural('Order', $ordersToday) }}</strong>
            <small>{{ $ordersTodayReady }} ready to pack · {{ $ordersTodayUnpaid }} unpaid</small>
        </article>
        <article class="db-kpi">
            <div class="db-kpi-head"><span>Today's Spa Appointments</span><i class="kpi-icon k-pink"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/></svg></i></div>
            <strong>{{ $spaBooked }} {{ \Illuminate\Support\Str::plural('Appointment', $spaBooked) }}</strong>
            <small>{{ $spaUpcoming }} upcoming · {{ $spaCompleted }} completed</small>
        </article>
        <article class="db-kpi">
            <div class="db-kpi-head"><span>Hotel Room Occupancy</span><i class="kpi-icon k-violet"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/></svg></i></div>
            <strong>{{ $roomsOccupied }} / {{ $roomsTotal }} {{ \Illuminate\Support\Str::plural('Room', $roomsTotal) }}</strong>
            <small>{{ $roomsOccupied }} occupied · {{ $roomsTotal - $roomsOccupied }} available</small>
        </article>
    </section>

    <section class="db-grid">
        <article class="dash-card db-card">
            <div class="dash-card-head"><h2>Revenue — Last 7 Days</h2><div class="legend"><span><i class="shop"></i>Shop</span><span><i class="spa"></i>Spa</span><span><i class="hotel"></i>Hotel</span></div></div>
            <div class="db-chart" role="img" aria-label="Revenue chart for the last 7 days">
                <div class="db-chart-plot">
                    @foreach ($ticks as $t)
                        <div class="db-gridline" style="bottom:{{ $t / $yMax * 100 }}%"><span>{{ $short($t) }}</span></div>
                    @endforeach
                    <div class="db-bars">
                        @foreach ($week as $day)
                            @php $total = $day['shop'] + $day['spa'] + $day['hotel']; @endphp
                            <div class="db-bar-col" title="{{ $day['label'] }} · {{ ks($total) }}">
                                <div class="db-bar" style="height:{{ $total / $yMax * 100 }}%">
                                    @if ($total > 0)
                                        <i class="shop" style="flex-grow:{{ $day['shop'] }}"></i>
                                        <i class="spa" style="flex-grow:{{ $day['spa'] }}"></i>
                                        <i class="hotel" style="flex-grow:{{ $day['hotel'] }}"></i>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="db-xlabels">
                    @foreach ($week as $day)<span>{{ $day['label'] }}</span>@endforeach
                </div>
            </div>
        </article>

        <article class="dash-card db-card">
            <div class="dash-card-head"><h2>Today's Spa Schedule</h2><a href="{{ route('admin.schedule.spa') }}">View Full Schedule <span>→</span></a></div>
            <div class="db-tl-scroll" data-tl-scroll>
                <div class="db-tl" style="height:{{ count($hourMarks) * 48 }}px">
                    @foreach ($hourMarks as $h)
                        <div class="db-tl-hour" style="top:{{ $h['top'] }}%"><span>{{ $h['label'] }}</span></div>
                    @endforeach
                    <div class="db-tl-lanes">
                        @foreach ($spaBlocks as $blk)
                            <a class="db-tl-block badge-{{ $blk['b']->booking_status }}" href="{{ route('admin.bookings.show', $blk['b']) }}" data-tl-item
                               style="top:{{ $blk['top'] }}%;height:{{ $blk['height'] }}%;left:{{ $blk['lane'] / $laneCount * 100 }}%;width:calc({{ 100 / $laneCount }}% - 6px)">
                                <b>{{ substr($blk['b']->spa_start_time, 0, 5) }} · {{ $blk['b']->pet->name }}</b>
                                <span>{{ $blk['b']->title() }} · {{ $blk['b']->user->name }}</span>
                            </a>
                        @endforeach
                        @if ($nowTop !== null)<i class="db-tl-now" style="top:{{ $nowTop }}%"></i>@endif
                    </div>
                    @if ($schedule->isEmpty())<p class="db-tl-empty">No spa appointments today.</p>@endif
                </div>
            </div>
        </article>
    </section>

    <article class="dash-card recent-orders-card">
        <div class="dash-card-head"><h2>Recent Orders</h2><a href="{{ route('admin.orders.index') }}">View All Orders <span>→</span></a></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Order ID</th><th>Customer</th><th>Services/Products</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse ($recentOrders as $order)
                @php $serviceText = $order->items->pluck('product_name')->filter()->take(2)->join(' + ') ?: '—'; @endphp
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}"><b>{{ $order->code() }}</b></a></td><td>{{ $order->user->name }}</td><td>{{ $serviceText }}</td><td><b>{{ ks($order->total_amount) }}</b></td>
                    <td><span class="badge badge-{{ $order->payment_status }}">{{ label($order->payment_status) }}</span></td><td><span class="badge badge-{{ $order->order_status }}">{{ label($order->order_status) }}</span></td>
                    <td><a href="{{ route('admin.orders.show', $order) }}" aria-label="View order">View</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </article>

    <article class="dash-card rooms-card rooms-page-card">
        <div class="dash-card-head"><div><h2>Pet Hotel Rooms Status</h2><p class="rooms-summary">{{ $rooms->count() }} Total Rooms · {{ $rooms->where('status', 'available')->count() }} Available · {{ $rooms->where('status', 'occupied')->count() }} Occupied · {{ $rooms->where('status', 'cleaning')->count() }} Cleaning</p></div><a class="dash-card-link" href="{{ route('admin.hotel.index') }}">Manage Rooms <span>→</span></a></div>
        <div class="dashboard-rooms roomy-rooms">
            @foreach ($rooms as $room)
                <article class="dashboard-room roomy-room {{ $room->status }}">
                    <img class="room-thumbnail" src="{{ $room->photoSrc() }}" alt="{{ $room->room_number }} {{ $room->roomType->name }}" loading="lazy">
                    <div class="room-details"><b>{{ $room->room_number }}</b><small>{{ $room->roomType->name }}</small></div>
                    <span class="room-status {{ $room->status }}">{{ label($room->status) }}</span>
                </article>
            @endforeach
        </div>
    </article>

    <section class="dashboard-bottom-grid">
        <article class="dash-card stock-card stock-page-card">
            <div class="stock-title low-stock"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.5 21h19z"/><path d="M12 9v5M12 18h.01"/></svg><h2>Low Stock Alert</h2></div>
            <p class="stock-subtitle">Items requiring immediate attention: {{ $lowStock->count() }} critical items</p>
            @forelse ($lowStock as $stock)
                <div class="stock-row"><div><b>{{ $stock->product->name }}</b><small>Only {{ $stock->stock_quantity }} left in stock · Reorder at {{ $stock->reorder_level }}</small></div><a href="{{ route('admin.products.index', ['stock' => 'low']) }}">Restock Now</a></div>
            @empty
                <p class="muted">All products are well stocked.</p>
            @endforelse
        </article>

        <article class="dash-card pet-promo-card">
            <span class="promo-blob"></span>
            <span class="promo-paw promo-paw-top"><svg viewBox="0 0 64 64" aria-hidden="true"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8" transform="rotate(-20 14 26)"/><ellipse cx="26" cy="15" rx="6" ry="8" transform="rotate(-6 26 15)"/><ellipse cx="38" cy="15" rx="6" ry="8" transform="rotate(6 38 15)"/><ellipse cx="50" cy="26" rx="6" ry="8" transform="rotate(20 50 26)"/></svg></span>
            <span class="promo-paw promo-paw-bottom"><svg viewBox="0 0 64 64" aria-hidden="true"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8" transform="rotate(-20 14 26)"/><ellipse cx="26" cy="15" rx="6" ry="8" transform="rotate(-6 26 15)"/><ellipse cx="38" cy="15" rx="6" ry="8" transform="rotate(6 38 15)"/><ellipse cx="50" cy="26" rx="6" ry="8" transform="rotate(20 50 26)"/></svg></span>
            <div class="pet-promo-copy">
                <h2>Happy Pets,<br>Happy Owners!</h2>
                <p>Take care of your furry friends<br>with Peko Paw!</p>
                <p class="promo-sub">Boost bookings with our holiday spa &amp; hotel packages.</p>
                <div class="promo-actions"><a href="{{ route('admin.products.index') }}">Book Now <span>→</span></a><a class="promo-secondary" href="{{ route('admin.spa.index') }}">Featured Highlights</a></div>
            </div>
            <img src="{{ asset(file_exists(public_path('images/dog-promo-cutout.png')) ? 'images/dog-promo-cutout.png' : 'images/dog-promo.jpg') }}" alt="Happy Peko Paw dog">
        </article>
    </section>
</div>

<script>
(function () {
    var box = document.querySelector('[data-tl-scroll]');
    if (!box) return;
    var target = box.querySelector('.db-tl-now') || box.querySelector('[data-tl-item]');
    if (target) box.scrollTop = Math.max(0, target.offsetTop - 24);
})();
</script>
@endsection
