@extends('layouts.admin')
@section('title', 'Spa schedule')

@section('content')
<div class="ss-head">
    <div>
        <h1>Spa schedule</h1>
        <p>{{ $date->format('l, j F Y') }} · Open {{ $cfg['open'] }}–{{ $cfg['close'] }} · {{ $cfg['stations'] }} grooming {{ Str::plural('station', $cfg['stations']) }}</p>
    </div>
    <form method="GET" class="ss-datenav">
        <a class="ss-nav-btn" href="{{ route('admin.schedule.spa', ['date' => $date->copy()->subDay()->toDateString()]) }}" aria-label="Previous day">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <label for="date" class="sr-only">Date</label>
        <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()">
        <a class="ss-nav-btn" href="{{ route('admin.schedule.spa', ['date' => $date->copy()->addDay()->toDateString()]) }}" aria-label="Next day">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        @unless ($date->isToday())
            <a class="ss-today" href="{{ route('admin.schedule.spa') }}">Today</a>
        @endunless
    </form>
</div>

<div class="ss-stats">
    <div class="ss-stat">
        <span class="ss-stat-label">Appointments</span>
        <b>{{ $stats['count'] }}</b>
        <small>{{ $stats['pending'] ? $stats['pending'].' pending confirmation' : 'All confirmed' }}</small>
    </div>
    <div class="ss-stat">
        <span class="ss-stat-label">Station utilization</span>
        <b>{{ $stats['utilization'] }}%</b>
        <div class="ss-meter"><span style="width:{{ min(100, $stats['utilization']) }}%"></span></div>
    </div>
    <div class="ss-stat">
        <span class="ss-stat-label">Busiest time</span>
        <b>{{ $stats['busiest'] ? $stats['busiest']['time']->format('g:i A') : '—' }}</b>
        <small>{{ $stats['busiest'] ? $stats['busiest']['busy'].' of '.$cfg['stations'].' stations busy' : 'No bookings yet' }}</small>
    </div>
    <div class="ss-stat">
        <span class="ss-stat-label">Next free start</span>
        <b>{{ $stats['nextFree'] ?? '—' }}</b>
        <small>{{ $stats['nextFree'] ? 'for '.$packages->first()['package']->name : 'Fully booked or closed' }}</small>
    </div>
</div>

<section class="ss-panel">
    <div class="ss-panel-head">
        <h2>Day timeline</h2>
        <div class="ss-legend">
            <span><i class="ss-swatch ss-pending"></i>Pending</span>
            <span><i class="ss-swatch ss-confirmed"></i>Confirmed</span>
            <span><i class="ss-swatch ss-checked_in"></i>In progress</span>
            <span><i class="ss-swatch ss-done"></i>Finished</span>
        </div>
    </div>

    <div class="ss-timeline-wrap">
        <div class="ss-timeline" style="--lanes:{{ $lanes }}">
            <div class="ss-axis">
                <div class="ss-lane-label"></div>
                <div class="ss-track">
                    @foreach ($hours as $h)
                        <span class="ss-hour" style="left:{{ $h['left'] }}%">{{ $h['label'] }}</span>
                    @endforeach
                </div>
            </div>

            <div class="ss-load">
                <div class="ss-lane-label">Load</div>
                <div class="ss-track ss-heat">
                    @foreach ($rows as $r)
                        @php($level = $r['busy'] / max(1, $cfg['stations']))
                        <span class="ss-heat-cell" style="--lvl:{{ min(1, $level) }}" title="{{ $r['time']->format('g:i A') }} · {{ $r['busy'] }}/{{ $cfg['stations'] }} busy" @class(['is-full' => $level >= 1])></span>
                    @endforeach
                </div>
            </div>

            @for ($lane = 0; $lane < $lanes; $lane++)
                <div class="ss-lane">
                    <div class="ss-lane-label">{{ $lane < $cfg['stations'] ? 'Station '.($lane + 1) : 'Overflow' }}</div>
                    <div class="ss-track ss-grid">
                        @foreach ($hours as $h)
                            <i class="ss-gridline" style="left:{{ $h['left'] }}%"></i>
                        @endforeach
                        @foreach (collect($blocks)->where('lane', $lane) as $blk)
                            @php($b = $blk['booking'])
                            @php($tone = in_array($b->booking_status, ['service_finished', 'completed']) ? 'done' : $b->booking_status)
                            <a class="ss-block ss-{{ $tone }}" href="{{ route('admin.bookings.show', $b) }}" style="left:{{ $blk['left'] }}%;width:{{ $blk['width'] }}%" title="{{ $b->pet->name }} · {{ $b->title() }} · {{ substr($b->spa_start_time, 0, 5) }}–{{ substr($b->spa_end_time, 0, 5) }}">
                                <b>{{ $b->pet->name }}</b>
                                <span>{{ substr($b->spa_start_time, 0, 5) }}–{{ substr($b->spa_end_time, 0, 5) }}</span>
                            </a>
                        @endforeach
                        @if ($now !== null)
                            <i class="ss-now" style="left:{{ $now }}%"></i>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>
</section>

<div class="ss-layout">
    <section class="ss-panel">
        <div class="ss-panel-head">
            <h2>Appointments <span class="ss-count">{{ $appointments->count() }}</span></h2>
        </div>
        <div class="ss-list">
            @forelse ($appointments as $b)
                <a class="ss-appt" href="{{ route('admin.bookings.show', $b) }}">
                    <div class="ss-appt-time">
                        <b>{{ substr($b->spa_start_time, 0, 5) }}</b>
                        <span>{{ substr($b->spa_end_time, 0, 5) }}</span>
                    </div>
                    <span class="ss-avatar">{{ strtoupper(mb_substr($b->pet->name, 0, 1)) }}</span>
                    <div class="ss-appt-info">
                        <div class="ss-appt-title"><b>{{ $b->pet->name }}</b><span>{{ $b->title() }}</span></div>
                        <div class="ss-appt-meta">
                            <span>{{ $b->user->name }}</span>
                            <span>{{ $b->durationMinutes() }} min</span>
                            <span class="ss-token">{{ $b->token }}</span>
                        </div>
                    </div>
                    <span class="badge badge-{{ $b->booking_status }}">{{ label($b->booking_status) }}</span>
                    <svg class="ss-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @empty
                <div class="ss-empty">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    <b>No spa appointments</b>
                    <span>Nothing is booked for {{ $date->format('j M') }}.</span>
                </div>
            @endforelse
        </div>
    </section>

    <section class="ss-panel">
        <div class="ss-panel-head">
            <h2>Free start times</h2>
            <span class="ss-hint">Without add-ons</span>
        </div>
        <div class="ss-free">
            @foreach ($packages as $row)
                <div class="ss-pkg">
                    <div class="ss-pkg-head">
                        <b>{{ $row['package']->name }}</b>
                        <span>{{ $row['package']->duration_minutes }} min · {{ count($row['starts']) }} {{ Str::plural('slot', count($row['starts'])) }}</span>
                    </div>
                    @if ($row['starts'])
                        <div class="ss-chips">
                            @foreach ($row['starts'] as $s)<span class="ss-chip">{{ $s }}</span>@endforeach
                        </div>
                    @else
                        <p class="ss-full">Fully booked or closed</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
