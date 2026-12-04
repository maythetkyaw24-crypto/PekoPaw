@extends('layouts.app')
@section('title', 'Spa booking – date & time')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Spa', route('spa.pet')], [$summary['pet']->name], ['Date & time']],
        'eyebrow' => 'Spa booking · '.$summary['pet']->name.' · '.$summary['package']->name,
        'title' => 'Choose an available <em>date &amp; time</em>',
        'sub' => 'Only start times with a free grooming station for the whole appointment are shown.',
        ] + \App\Support\Wizard::spa(3, $summary['modifying'] ?? null) + [
    ])
@endsection

@section('content')
@include('spa._modifying')
@php
    $start = $month->copy()->startOfMonth();
    $prev = $month->copy()->subMonth();
    $next = $month->copy()->addMonth();
@endphp
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('spa.book') }}" class="container layout-side">
        @csrf
        <div class="stack" style="gap:20px">
            <div class="card">
                <div class="cal-head">
                    <h3>{{ $month->format('F Y') }}</h3>
                    <div class="row">
                        @if ($month->gt(today()->startOfMonth()))<a class="icon-btn" href="{{ route('spa.datetime', ['month' => $prev->format('Y-m')]) }}" aria-label="Previous month">‹</a>@endif
                        <a class="icon-btn" href="{{ route('spa.datetime', ['month' => $next->format('Y-m')]) }}" aria-label="Next month">›</a>
                    </div>
                </div>
                <div class="cal">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="dow">{{ $d }}</div>@endforeach
                    @for ($b = 1; $b < $start->dayOfWeekIso; $b++)<div class="blank"></div>@endfor
                    @for ($d = $start->copy(); $d->month === $month->month; $d->addDay())
                        @php($key = $d->toDateString())
                        @if (isset($freeDays[$key]))
                            <a class="day {{ $date === $key ? 'sel' : '' }}" href="{{ route('spa.datetime', ['month' => $month->format('Y-m'), 'date' => $key]) }}" @if ($date === $key) aria-current="date" @endif>
                                {{ $d->day }}<small class="{{ $freeDays[$key] <= 3 ? 'few' : '' }}">{{ $freeDays[$key] }} {{ $freeDays[$key] === 1 ? 'time' : 'times' }}</small>
                            </a>
                        @else
                            <div class="day off" aria-disabled="true">{{ $d->day }}<small>{{ $d->lt(today()) ? '' : ($d->isToday() ? 'No times left' : 'Full') }}</small></div>
                        @endif
                    @endfor
                </div>
                <div class="legend"><span><i style="background:#fff"></i>Available</span><span><i style="background:#F1F7E5"></i>Fully booked / closed</span><span><i style="background:var(--orange)"></i>Selected</span></div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Available start times</h3>
                    <span class="small muted">{{ $date ? \Illuminate\Support\Carbon::parse($date)->format('l, j F') : 'Choose a day' }} · {{ $summary['minutes'] }}-min appointment</span></div>
                <p class="xs muted" style="margin:-4px 0 14px">Open {{ \Illuminate\Support\Carbon::parse($hours['open'])->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($hours['close'])->format('g:i A') }}.
                    The whole appointment (package + add-ons) must finish by closing time, and we groom up to {{ $hours['stations'] }} pets at the same time.</p>
                @if (empty($times))
                    <p class="small muted" style="margin:0">No free start times in this month for a {{ $summary['minutes'] }}-minute appointment. Try the next month or fewer add-ons.</p>
                @else
                    <input type="hidden" name="spa_date" value="{{ $date }}">
                    @if ($isToday)
                        <p class="today-note" role="note">Booking for <b>today</b> – it is now <b data-clock>{{ now()->format('g:i A') }}</b>.
                            Times that have passed{{ $hours['lead_minutes'] > 0 ? ' or start within '.($hours['lead_minutes'] >= 60 && $hours['lead_minutes'] % 60 === 0 ? ($hours['lead_minutes'] / 60).' hour'.($hours['lead_minutes'] > 60 ? 's' : '') : $hours['lead_minutes'].' minutes') : '' }} are switched off.</p>
                    @endif
                    <fieldset style="border:0;padding:0;margin:0">
                        <legend class="sr-only">Start time</legend>
                        <div class="times" data-time-grid data-lead="{{ $hours['lead_minutes'] * 60 }}" data-server-now="{{ now()->getTimestamp() }}" data-tz="{{ config('app.timezone') }}">
                            @foreach ($grid as $slot)
                                @php($ok = $slot['status'] === 'ok')
                                <label class="choice time-{{ $slot['status'] }}" data-start-ts="{{ $slot['ts'] }}" @unless ($ok) aria-disabled="true" @endunless>
                                    <input type="radio" name="spa_start_time" value="{{ $slot['time'] }}" @checked($ok && $chosenTime === $slot['time']) @disabled(! $ok) required>
                                    <span class="tick" aria-hidden="true"></span>
                                    <b>{{ \Illuminate\Support\Carbon::parse($slot['time'])->format('g:i A') }}</b>
                                    <small data-state>{{ match ($slot['status']) { 'past' => 'Passed', 'full' => 'Fully booked', default => 'until '.\Illuminate\Support\Carbon::parse($slot['end'])->format('g:i A') } }}</small>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <p class="error" role="alert" data-time-expired hidden style="margin-top:10px">The time you picked has just passed. Please choose a later time.</p>
                @endif
                @error('spa_start_time')<p class="error" role="alert" style="margin-top:10px">{{ $message }}</p>@enderror
                @error('spa_date')<p class="error" role="alert" style="margin-top:10px">{{ $message }}</p>@enderror
                <div class="field" style="margin:18px 0 0">
                    <label for="customer_note">Notes for the groomer (optional)</label>
                    <textarea id="customer_note" name="customer_note" placeholder="Allergies, nervous with dryers, favourite treats…">{{ old('customer_note') }}</textarea>
                </div>
            </div>
            <a class="link" href="{{ route('spa.services') }}" style="align-self:flex-start">‹ Change services</a>
        </div>

        @include('spa._summary', ['summary' => $summary, 'date' => $date, 'buttonLabel' => 'Create spa booking', 'disabled' => empty($times)])
    </form>
</section>
@endsection
