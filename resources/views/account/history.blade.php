@extends('layouts.app')
@section('title', 'Order history')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Order history']],
        'title' => 'Order <em>history</em>',
        'sub' => 'Your product orders and spa / hotel bookings.',
    ])
@endsection

@section('content')
@php
    $statusOptions = $tab === 'orders'
        ? array_merge(['pending'], array_diff(\App\Models\Order::STATUSES, ['pending']))
        : \App\Models\Booking::STATUSES;
@endphp
<section class="section" style="padding-top:10px">
    <div class="container">
        <div class="row between" style="margin-bottom:18px">
            <nav class="tabs" aria-label="History type">
                <a href="{{ route('history', ['tab' => 'orders']) }}" class="{{ $tab === 'orders' ? 'active' : '' }}">Product orders ({{ $counts['orders'] }})</a>
                <a href="{{ route('history', ['tab' => 'spa']) }}" class="{{ $tab === 'spa' ? 'active' : '' }}">Spa bookings ({{ $counts['spa'] }})</a>
                <a href="{{ route('history', ['tab' => 'hotel']) }}" class="{{ $tab === 'hotel' ? 'active' : '' }}">Hotel bookings ({{ $counts['hotel'] }})</a>
            </nav>
            <form method="GET" class="row" style="gap:8px">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" onchange="this.form.submit()" style="min-height:40px;border-radius:999px;background:#fff;width:auto">
                    <option value="">Status: All</option>
                    @foreach ($statusOptions as $s)<option value="{{ $s }}" @selected($status === $s)>{{ label($s) }}</option>@endforeach
                </select>
                <noscript><button class="btn btn-ghost btn-sm" type="submit">Filter</button></noscript>
            </form>
        </div>

        <div class="card table-wrap" data-live="history-{{ $tab }}">
            @if ($tab === 'orders')
                <table>
                    <thead><tr><th>Order no.</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse ($orders as $o)
                        @php($pay = $o->payments->whereIn('payment_status', ['paid', 'refunded'])->first())
                        <tr>
                            <td><b>{{ $o->code() }}</b></td>
                            <td>{{ $o->created_at->format('j M Y') }}</td>
                            <td>{{ $o->items_count }} items</td>
                            <td><b>{{ ks($o->total_amount) }}</b></td>
                            <td>{{ $pay->payment_method ?? '—' }}</td>
                            <td>
                                @if ($o->payment_status !== 'paid' && $o->order_status === 'pending')<span class="badge badge-unpaid">Not paid</span>
                                @else<span class="badge badge-{{ $o->stage() }}">{{ label($o->order_status) }}</span>@endif
                                @if ($o->stage() === 'handed_over' && $o->delivery_provider)<br><span class="xs muted">{{ $o->delivery_provider }}{{ $o->tracking_number ? ' · '.$o->tracking_number : '' }}</span>@endif
                            </td>
                            <td>
                                @if ($o->payment_status !== 'paid' && $o->order_status === 'pending' && ! $o->payments->contains(fn ($p) => $p->awaitingVerification()))
                                    <a href="{{ route('orders.pay', $o) }}" style="font-weight:600">Pay now</a> ·
                                @elseif ($o->payments->contains(fn ($p) => $p->awaitingVerification()))
                                    <span class="badge badge-pending">Payment being verified</span> ·
                                @endif
                                <a href="{{ route('account.orders.show', $o) }}" style="font-weight:600">{{ $o->stage() === 'handed_over' ? 'Track & confirm delivery' : 'View receipt' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No product orders yet. <a href="{{ route('shop.index') }}">Visit the shop</a></td></tr>
                    @endforelse
                    </tbody>
                </table>
                <p class="xs muted" style="margin:14px 0 0">Shop orders are paid in full. Status updates here automatically. @php($retDays = \App\Support\Settings::days('auto_complete_days'))Delivered items can be returned{{ $retDays ? ' within '.$retDays.' days' : '' }}.</p>
                {{ $orders->links() }}
            @else
                <table>
                    <thead><tr><th>Booking</th><th>{{ $tab === 'spa' ? 'Service' : 'Room' }}</th><th>{{ $tab === 'spa' ? 'Pet' : 'Pets' }}</th><th>{{ $tab === 'spa' ? 'Date & time' : 'Stay' }}</th><th>Total</th><th>Token</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse ($bookings as $b)
                        <tr>
                            <td><b>{{ $b->code() }}</b></td>
                            <td>{{ $b->title() }}</td>
                            <td>{{ $b->petNames() }}</td>
                            <td class="small">{{ $b->serviceDateLabel() }}</td>
                            <td><b>{{ ks($b->total_amount) }}</b></td>
                            <td>{{ $b->depositPaid() ? $b->token : '—' }}</td>
                            <td>
                                @if (! $b->depositPaid() && $b->booking_status === 'pending')<span class="badge badge-unpaid">Deposit due</span>
                                @else<span class="badge badge-{{ $b->booking_status }}">{{ label($b->booking_status) }}</span>@endif
                            </td>
                            <td>
                                @if (! $b->depositPaid() && $b->booking_status === 'pending' && $b->payments->contains(fn ($p) => $p->awaitingVerification()))<span class="badge badge-pending">Deposit being verified</span> ·
                                @elseif (! $b->depositPaid() && $b->booking_status === 'pending')<a href="{{ route('bookings.deposit', $b) }}" style="font-weight:600">Pay deposit</a> · @endif
                                <a href="{{ route('account.bookings.show', $b) }}" style="font-weight:600">View</a>
                                {{-- Cancel booking? --}}
                                @if ($b->canBeCancelledByCustomer()) · <a href="{{ route('bookings.cancel', $b) }}" style="font-weight:600;color:var(--red)">Cancel</a>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">No {{ $tab }} bookings yet. <a href="{{ $tab === 'spa' ? route('spa.pet') : route('hotel.index') }}">Book now</a></td></tr>
                    @endforelse
                    </tbody>
                </table>
                <p class="xs muted" style="margin:14px 0 0">Free cancellation up to {{ config('shop.free_cancel_hours') }} hours before a booking (deposit refunded). After that the deposit is kept.</p>
                {{ $bookings->links() }}
            @endif
        </div>
    </div>
</section>
@endsection
