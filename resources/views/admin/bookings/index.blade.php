@extends('layouts.admin')
@section('title', 'Bookings')

@section('content')
@php
    // Hotel and Spa are separate views; "All" stays available. Query strings keep search / date / status.
    $keep = request()->only('q', 'date');
    $typeTabs = [
        'hotel' => ['Hotel Bookings', 'bed'],
        'spa' => ['Spa Bookings', 'spark'],
        'all' => ['All', 'grid'],
    ];
    $icons = [
        'bed' => '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4M2 18h20"/>',
        'spark' => '<path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>',
        'grid' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
    ];
    $tabTotal = fn ($t) => $t === 'all' ? (int) $typeCounts->sum('total') : (int) ($typeCounts[$t]->total ?? 0);
    $tabPending = fn ($t) => $t === 'all' ? (int) $typeCounts->sum('pending') : (int) ($typeCounts[$t]->pending ?? 0);
    $statusLabel = fn ($s) => match ($s) { 'pending' => 'To review', 'checked_in' => 'Arrived / in service', default => label($s) };
@endphp
<div data-live="bookings-list">
<div class="page-title tk-title"><h1>Hotel &amp; spa bookings</h1>@include('admin.partials.token-check')</div>

{{-- 1. Which list: Hotel / Spa / All --}}
<nav class="bk-types" aria-label="Booking type">
    @foreach ($typeTabs as $t => [$text, $icon])
        <a href="{{ route('admin.bookings.index', ['type' => $t, 'status' => $status] + $keep) }}" class="bk-type bk-type-{{ $t }} {{ $type === $t ? 'active' : '' }}" @if ($type === $t) aria-current="page" @endif>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
            <span>{{ $text }}</span>
            @if ($t === 'all')
                <span class="bk-type-count">{{ $tabTotal($t) }}</span>
                @if ($tabPending($t))<span class="bk-type-review" title="{{ $tabPending($t) }} to review">{{ $tabPending($t) }} to review</span>@endif
            @endif
        </a>
    @endforeach
</nav>

{{-- 2. Status within that list --}}
<nav class="tabs" aria-label="Filter by status">
    <a href="{{ route('admin.bookings.index', ['type' => $type] + $keep) }}" class="{{ $status ? '' : 'active' }}">All ({{ $counts->sum() }})</a>
    @foreach (\App\Models\Booking::STATUSES as $s)
        <a href="{{ route('admin.bookings.index', ['type' => $type, 'status' => $s] + $keep) }}" class="{{ $status === $s ? 'active' : '' }}">
            {{ $statusLabel($s) }} ({{ $counts[$s] ?? 0 }})
        </a>
    @endforeach
</nav>

<form method="GET" class="card bk-filters">
    <input type="hidden" name="type" value="{{ $type }}">
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <div class="field bk-search"><label for="q">Search</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Token, pet or owner"></div>
    <div class="field"><label for="date">{{ $type === 'spa' ? 'Appointment date' : ($type === 'hotel' ? 'Staying on' : 'Service date') }}</label><input id="date" type="date" name="date" value="{{ request('date') }}"></div>
    <button class="btn btn-coral bk-filter-btn" type="submit">Filter</button>
    @if (request('q') || request('date'))
        <a class="btn btn-light bk-filter-btn" href="{{ route('admin.bookings.index', ['type' => $type, 'status' => $status]) }}">Clear</a>
    @endif
</form>

<div class="card table-wrap">
    <table class="bk-table bk-table-{{ $type }}">
        <thead>
            <tr>
                <th>Booking ID</th>
                @if ($type === 'hotel')
                    <th>Room type</th><th>Pet / owner</th><th>Check-in → check-out</th>
                @elseif ($type === 'spa')
                    <th>Package / services</th><th>Pet / owner</th><th>Appointment</th>
                @else
                    <th>Service</th><th>Pet / owner</th><th>When</th>
                @endif
                <th>Deposit</th><th>Status</th><th><span class="sr-only">Action</span></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($bookings as $b)
            <tr>
                <td><b>{{ $b->code() }}</b><br><span class="small muted">{{ $b->token }}</span></td>

                @if ($type === 'hotel')
                    <td><b class="bk-strong">{{ $b->roomType->name ?? '—' }}</b>@if ($b->room)<br><span class="small muted">Room {{ $b->room->room_number }}</span>@else<br><span class="small muted">Room not assigned</span>@endif</td>
                @elseif ($type === 'spa')
                    <td class="bk-wrap"><b class="bk-strong">{{ $b->title() }}</b></td>
                @else
                    <td><span class="bk-kind bk-kind-{{ $b->booking_type }}">{{ $b->booking_type === 'spa' ? 'Spa' : 'Hotel' }}</span><br><span class="small">{{ $b->title() }}</span></td>
                @endif

                <td>{{ $b->petNames() ?: $b->pet->name }}<br><span class="small muted">{{ $b->user->name }}</span></td>

                @if ($b->booking_type === 'hotel')
                    <td class="small">
                        <b class="bk-strong">{{ $b->hotel_checkin_date?->format('j M') }} → {{ $b->hotel_checkout_date?->format('j M Y') }}</b><br>
                        <span class="muted">{{ $b->nights() }} {{ \Illuminate\Support\Str::plural('night', $b->nights()) }}@if ($type === 'all' && $b->room) · Room {{ $b->room->room_number }}@endif</span>
                    </td>
                @else
                    <td class="small">
                        <b class="bk-strong">{{ $b->spa_date?->format('D j M Y') }}</b><br>
                        <span class="muted">{{ $b->spaTimeLabel() }}</span>
                    </td>
                @endif

                <td>
                    @if ($b->depositPaid())<span class="badge badge-paid">Paid</span>
                    @elseif ($b->payments->where('payment_status', 'pending')->whereNotNull('submitted_at')->count())<span class="badge badge-pending">To verify</span>
                    @else<span class="badge badge-unpaid">Unpaid</span>@endif
                </td>
                <td><span class="badge badge-{{ $b->booking_status }}">{{ $statusLabel($b->booking_status) }}</span></td>
                <td><a class="btn btn-light btn-sm" href="{{ route('admin.bookings.show', $b) }}">{{ $b->booking_status === 'pending' ? 'Review' : 'Open' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted bk-empty">No {{ $type === 'all' ? '' : $type }} bookings{{ $status ? ' with status “'.$statusLabel($status).'”' : '' }}{{ request('q') || request('date') ? ' for this search' : '' }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $bookings->links() }}
</div>
@endsection
