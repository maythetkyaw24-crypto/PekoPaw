@extends('layouts.admin')
@section('title', 'Hotel availability')

@section('content')
<div class="page-title">
    <div>
        <h1>Hotel availability</h1>
        <p class="small muted" style="margin:4px 0 0">Free rooms per night for the next 14 days.</p>
    </div>
    <form method="GET" style="display:flex;align-items:center;gap:8px;flex-wrap:nowrap">
        <a class="btn btn-light btn-sm" href="{{ route('admin.schedule.hotel', ['from' => $from->copy()->subWeek()->toDateString()]) }}" aria-label="Previous week">‹</a>
        <label for="from" class="sr-only">From</label>
        <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" onchange="this.form.submit()" style="width:auto">
        <a class="btn btn-light btn-sm" href="{{ route('admin.schedule.hotel', ['from' => $from->copy()->addWeek()->toDateString()]) }}" aria-label="Next week">›</a>
    </form>
</div>

<div class="card table-wrap">
    <table class="avail">
        <thead><tr><th>Room type</th>
            @foreach (array_keys($types->first()['nights'] ?? []) as $night)
                @php($d = \Illuminate\Support\Carbon::parse($night))
                <th class="num" style="{{ $d->isWeekend() ? 'background:#FAF9F4' : '' }}">{{ $d->format('D') }}<br>{{ $d->format('j M') }}</th>
            @endforeach
        </tr></thead>
        <tbody>
        @foreach ($types as $row)
            <tr>
                <td><b>{{ $row['type']->name }}</b><br><span class="xs muted">{{ $row['inService'] }} in service @if ($row['type']->maintenance_count)· {{ $row['type']->maintenance_count }} maintenance @endif</span></td>
                @foreach ($row['nights'] as $free)
                    <td class="num"><span class="badge {{ $free < 1 ? 'badge-cancelled' : ($free === 1 ? 'badge-pending' : 'badge-paid') }}">{{ $free }}</span></td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Stays in this period ({{ $stays->count() }})</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Booking</th><th>Pets</th><th>Room type</th><th>Stay</th><th>Room</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($stays as $b)
            <tr>
                <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code() }}</a><br><span class="xs muted">{{ $b->user->name }}</span></td>
                <td>{{ $b->petNames() }}</td>
                <td>{{ $b->roomType->name }}</td>
                <td>{{ $b->serviceDateLabel() }}</td>
                <td>{{ $b->room->room_number ?? '—' }}</td>
                <td><span class="badge badge-{{ $b->booking_status }}">{{ label($b->booking_status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No stays.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
