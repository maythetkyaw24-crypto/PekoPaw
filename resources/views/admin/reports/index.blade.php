@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
@php
    $icons = [
        'sales' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
        'orders' => '<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
        'bookings' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'inventory' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/>',
        'payments' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    ];
    $palette = ['#648126', '#6E8E2A', '#B5D56F', '#C9E196', '#E7F5C3'];
    $breakdownTotal = array_sum($report['breakdown']);
    $fmt = fn ($v) => $report['breakdownMoney'] ? ks($v) : number_format($v);
    $typeName = fn ($t) => \Illuminate\Support\Str::before($t, ' –');
    $typeSub = fn ($t) => \Illuminate\Support\Str::after($t, '– ');
@endphp

<div class="rp-head">
    <div>
        <h1>Reports &amp; Analytics</h1>
        <p>Generate and analyze sales, orders, bookings, and inventory reports.</p>
    </div>
    <details class="rp-export">
        <summary class="rp-btn-outline">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
            Export Report (CSV/PDF)
        </summary>
        <div class="rp-export-menu">
            <a href="{{ route('admin.reports.export', ['format' => 'excel'] + $input) }}">Excel / CSV</a>
            <a href="{{ route('admin.reports.export', ['format' => 'pdf'] + $input) }}">PDF</a>
        </div>
    </details>
</div>

{{-- Report Type? → Select Date Range → Summary Period? --}}
<form method="GET" action="{{ route('admin.reports.index') }}" class="rp-card rp-filters">
    <div class="rp-field rp-field-type">
        <label for="type">Report Type</label>
        <div class="rp-select">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
            <select id="type" name="type">
                @foreach ($types as $key => $text)<option value="{{ $key }}" @selected($input['type'] === $key)>{{ str_replace(' – ', ' - ', $text) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="rp-field"><label for="from">From</label><input id="from" type="date" name="from" value="{{ $input['from'] }}"></div>
    <div class="rp-field"><label for="to">To</label><input id="to" type="date" name="to" value="{{ $input['to'] }}" min="{{ $input['from'] }}"></div>
    <div class="rp-field">
        <label for="period">Summary</label>
        <select id="period" name="period">
            @foreach ($periods as $key => $text)<option value="{{ $key }}" @selected($input['period'] === $key)>{{ $text }}</option>@endforeach
        </select>
    </div>
    <button class="rp-btn" type="submit">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/></svg>
        Generate Report
    </button>
</form>

{{-- Report type cards --}}
<div class="rp-types">
    @foreach ($types as $key => $text)
        <a class="rp-type {{ $input['type'] === $key ? 'active' : '' }}" href="{{ route('admin.reports.index', ['type' => $key] + $input) }}" @if ($input['type'] === $key) aria-current="page" @endif>
            <div class="rp-type-title">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$key] !!}</svg>
                <b>{{ $typeName($text) }}</b>
            </div>
            <span class="rp-type-sub">{{ $typeSub($text) }}</span>
            <span class="rp-type-stat">
                @if ($key === 'sales' && $overview['sales']['change'] !== null)
                    @php $up = $overview['sales']['change'] >= 0; @endphp
                    <span class="{{ $up ? 'rp-up' : 'rp-down' }}">{{ $up ? '↗ +' : '↘ ' }}{{ $overview['sales']['change'] }}%</span> vs previous period
                @else
                    {{ $overview[$key]['value'] }}
                @endif
            </span>
        </a>
    @endforeach
</div>

<div class="rp-main">
    {{-- Core reporting view --}}
    <section class="rp-card rp-core">
        <div class="rp-card-head">
            <h2>Core Reporting View</h2>
            <span class="rp-muted">{{ $typeName($report['title']) }} · {{ $report['from']->format('j M Y') }} – {{ $report['to']->format('j M Y') }}</span>
        </div>

        <div class="rp-kpis">
            @foreach ($report['summary'] as $label => $value)
                <div class="rp-kpi"><span>{{ $label }}</span><b>{{ $value }}</b></div>
            @endforeach
        </div>

        @if (! $report['hasData'])
            {{-- Data Available? No → Show No Data Message → Change date range --}}
            <div class="rp-empty">
                <h3>No data for this date range</h3>
                <p>There is nothing to show for {{ $report['from']->format('j M Y') }} – {{ $report['to']->format('j M Y') }}. Try a different date range above.</p>
            </div>
        @elseif ($chart)
            <div class="rp-chart-head">
                <h3>{{ $report['chartLabel'] }} Trend ({{ $report['from']->format('M j') }} – {{ $report['to']->format('M j, Y') }})</h3>
                <span class="rp-legend"><i></i>{{ $periods[$report['period']] }}</span>
            </div>
            <div class="rp-chart" data-rp-chart>
                <svg viewBox="0 0 {{ $chart['w'] }} {{ $chart['h'] }}" role="img" aria-label="{{ $report['chartLabel'] }} by {{ $report['period'] }} period" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="rpArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#6E8E2A" stop-opacity=".32"/>
                            <stop offset="100%" stop-color="#6E8E2A" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    @foreach ($chart['ticks'] as $t)
                        <line x1="{{ $chart['left'] }}" x2="{{ $chart['w'] - $chart['right'] }}" y1="{{ $t['y'] }}" y2="{{ $t['y'] }}" class="rp-grid"/>
                    @endforeach
                    <path d="{{ $chart['area'] }}" fill="url(#rpArea)"/>
                    <path d="{{ $chart['line'] }}" class="rp-line"/>
                    <line class="rp-guide" x1="0" x2="0" y1="{{ $chart['top'] }}" y2="{{ $chart['baseY'] }}" hidden/>
                </svg>
                {{-- Labels and the hover dot are HTML so they keep their shape when the chart stretches --}}
                @foreach ($chart['ticks'] as $t)
                    <span class="rp-axis rp-axis-y" style="top:{{ round($t['y'] / $chart['h'] * 100, 3) }}%;right:{{ round((1 - ($chart['left'] - 10) / $chart['w']) * 100, 3) }}%">{{ $t['label'] }}</span>
                @endforeach
                @foreach ($chart['points'] as $p)
                    @if ($p['showLabel'])<span class="rp-axis rp-axis-x" style="left:{{ round($p['x'] / $chart['w'] * 100, 3) }}%">{{ $p['label'] }}</span>@endif
                @endforeach
                <span class="rp-dot" hidden></span>
                <div class="rp-tip" hidden><span></span><b></b></div>
                <script type="application/json">{!! json_encode(['points' => $chart['points'], 'w' => $chart['w'], 'money' => in_array($report['type'], ['sales', 'payments'])], JSON_HEX_TAG) !!}</script>
            </div>
        @endif
    </section>

    <aside class="rp-side">
        {{-- Breakdown donut --}}
        <section class="rp-card">
            <h2>{{ $report['breakdownTitle'] }}</h2>
            @if ($breakdownTotal > 0)
                <div class="rp-donut-wrap">
                    <svg class="rp-donut" viewBox="0 0 42 42" role="img" aria-label="{{ $report['breakdownTitle'] }}">
                        <circle cx="21" cy="21" r="15.915" fill="none" stroke="#F0F4E6" stroke-width="7"/>
                        @php $offset = 25; @endphp
                        @foreach ($report['breakdown'] as $label => $value)
                            @php $pct = $value / $breakdownTotal * 100; @endphp
                            <circle cx="21" cy="21" r="15.915" fill="none" stroke="{{ $palette[$loop->index % 5] }}" stroke-width="7"
                                stroke-dasharray="{{ round($pct, 3) }} {{ round(100 - $pct, 3) }}" stroke-dashoffset="{{ round($offset, 3) }}"><title>{{ $label }}: {{ $fmt($value) }}</title></circle>
                            @php $offset -= $pct; @endphp
                        @endforeach
                    </svg>
                    <ul class="rp-bars">
                        @foreach ($report['breakdown'] as $label => $value)
                            <li>
                                <div><span title="{{ $label }}">{{ $label }}</span><b>{{ round($value / $breakdownTotal * 100) }}%</b></div>
                                <i><em style="width:{{ max(3, round($value / max($report['breakdown']) * 100)) }}%;background:{{ $palette[$loop->index % 5] }}"></em></i>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="rp-muted">Nothing to show for this range.</p>
            @endif
        </section>
    </aside>
</div>

@if ($report['hasData'])
    <div class="rp-tables">
        <section class="rp-card rp-table-card">
            <h2>{{ $periods[$report['period']] }} summary</h2>
            <div class="rp-scroll">
                <table class="rp-table">
                    <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($report['rows'] as $row)
                        <tr>@foreach ($row as $i => $cell)<td>@if ($i === 0)<b>{{ $cell }}</b>@else{{ $cell }}@endif</td>@endforeach</tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="rp-card rp-table-card rp-fit">
            <h2>{{ $report['extraTitle'] }}</h2>
            <div class="rp-scroll">
                <table class="rp-table">
                    <thead><tr>@foreach ($report['extraColumns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                    @forelse ($report['extraRows'] as $row)
                        <tr>@foreach ($row as $cell)<td>@if ($cell === 'LOW STOCK')<span class="rp-pill rp-pill-warn">Low stock</span>@elseif ($cell === 'OK')<span class="rp-pill rp-pill-ok">OK</span>@else{{ $cell }}@endif</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($report['extraColumns']) }}" class="rp-muted">Nothing to show.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endif

<script>
(function () {
    var from = document.getElementById('from'), to = document.getElementById('to');
    if (!from || !to) return;
    function sync() {
        to.min = from.value || '';
        if (from.value && to.value && to.value < from.value) to.value = from.value;
    }
    from.addEventListener('change', sync);
    from.addEventListener('input', sync);
    sync();
})();

(function () {
    var box = document.querySelector('[data-rp-chart]');
    if (!box) return;
    var data = JSON.parse(box.querySelector('script[type="application/json"]').textContent);
    var svg = box.querySelector('svg'), tip = box.querySelector('.rp-tip');
    var guide = svg.querySelector('.rp-guide'), dot = box.querySelector('.rp-dot');
    var fmt = function (v) { return Number(v).toLocaleString() + (data.money ? ' Ks' : ''); };
    function show(e) {
        var r = svg.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * data.w, best = data.points[0];
        data.points.forEach(function (p) { if (Math.abs(p.x - x) < Math.abs(best.x - x)) best = p; });
        guide.setAttribute('x1', best.x); guide.setAttribute('x2', best.x);
        guide.hidden = dot.hidden = tip.hidden = false;
        tip.querySelector('span').textContent = best.label;
        tip.querySelector('b').textContent = fmt(best.value);
        var px = best.x / data.w * r.width, py = best.y / svg.viewBox.baseVal.height * r.height;
        dot.style.left = px + 'px'; dot.style.top = py + 'px';
        tip.style.left = Math.min(Math.max(px, 70), r.width - 70) + 'px';
        tip.style.top = Math.max(py - 14, 0) + 'px';
    }
    svg.addEventListener('mousemove', show);
    svg.addEventListener('mouseleave', function () { guide.hidden = dot.hidden = tip.hidden = true; });
})();
</script>
@endsection
