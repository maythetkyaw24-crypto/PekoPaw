@extends('layouts.app')
@section('title', $roomType->name.' – stay dates')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Pet Hotel', route('hotel.index')], [$roomType->name]],
        'eyebrow' => 'Pet hotel · '.$roomType->name,
        'title' => 'Select your pet and <em>stay dates</em>',
        ] + \App\Support\Wizard::hotel(2, $roomType, $modifying) + [
    ])
@endsection

@section('content')
@include('hotel._modifying')
@php
    $start = $month->copy()->startOfMonth();
    $prev = $month->copy()->subMonth();
    $next = $month->copy()->addMonth();
    $oldPets = array_map('intval', old('pet_ids', $chosenPets ?? $pets->take(1)->pluck('pet_id')->all()));
@endphp
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('hotel.book', $roomType) }}" class="container layout-side">
        @csrf
        <div class="stack" style="gap:20px">
            <fieldset class="card" style="margin:0">
                <legend class="sr-only">Select your pet</legend>
                <div class="card-head"><h3>Select your pet</h3><span class="small muted">Up to {{ $roomType->max_pets }} {{ \Illuminate\Support\Str::plural('pet', $roomType->max_pets) }} from your home</span></div>
                <div class="grid g2" style="gap:12px">
                    @foreach ($pets as $pet)
                        <label class="choice">
                            <input type="checkbox" name="pet_ids[]" value="{{ $pet->pet_id }}" @checked(in_array($pet->pet_id, $oldPets))>
                            <span class="tick" aria-hidden="true" style="border-radius:7px"></span>
                            <span class="row" style="flex-wrap:nowrap">
                                <span class="pet-avatar {{ $pet->animalCategory->name === 'Cat' ? 'cat' : '' }}" aria-hidden="true">@include('partials.pet-icon', ['cat' => $pet->animalCategory->name === 'Cat'])</span>
                                <span><h4>{{ $pet->name }}</h4><span class="xs">{{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Mixed' }}</span></span>
                            </span>
                        </label>
                    @endforeach
                    <a class="add-card" href="{{ route('pets.create', ['back' => route('hotel.stay', $roomType)]) }}">+ Add a new pet</a>
                </div>
            </fieldset>

            <div class="card">
                <div class="card-head"><h3>Check-in and check-out</h3><span class="badge badge-pending" data-stay-nights>Choose dates</span></div>
                <div class="form-grid">
                    <div class="field"><label for="checkin">Check-in · from 12:00 PM</label><input id="checkin" type="date" name="checkin" value="{{ old('checkin', $checkin) }}" min="{{ today()->toDateString() }}" required></div>
                    <div class="field"><label for="checkout">Check-out · by 11:00 AM</label><input id="checkout" type="date" name="checkout" value="{{ old('checkout', $checkout) }}" min="{{ today()->addDay()->toDateString() }}" required></div>
                </div>
                @error('checkin')<p class="error" role="alert">{{ $message }}</p>@enderror
                @error('checkout')<p class="error" role="alert">{{ $message }}</p>@enderror
                @error('pet_ids')<p class="error" role="alert">{{ $message }}</p>@enderror
                <p class="xs muted" style="margin:6px 0 12px">Each night shows the rooms left: rooms in service minus stays that overlap that night. Stays up to {{ $maxNights }} nights.</p>
                <div class="cal-head">
                    <h3>{{ $month->format('F Y') }}</h3>
                    <div class="row">
                        @if ($month->gt(today()->startOfMonth()))<a class="icon-btn" href="{{ route('hotel.stay', [$roomType, 'month' => $prev->format('Y-m')]) }}" aria-label="Previous month">‹</a>@endif
                        <a class="icon-btn" href="{{ route('hotel.stay', [$roomType, 'month' => $next->format('Y-m')]) }}" aria-label="Next month">›</a>
                    </div>
                </div>
                <div class="cal" data-stay-cal data-rate="{{ (float) $roomType->price_per_night }}" data-max-nights="{{ (int) config('shop.hotel.max_nights', 30) }}">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="dow">{{ $d }}</div>@endforeach
                    @for ($b = 1; $b < $start->dayOfWeekIso; $b++)<div class="blank"></div>@endfor
                    @for ($d = $start->copy(); $d->month === $month->month; $d->addDay())
                        @php($key = $d->toDateString())
                        @php($left = $free[$key] ?? 0)
                        @if ($d->lt(today()) || $left < 1)
                            <div class="day off" aria-disabled="true" @unless ($d->lt(today())) data-full-date="{{ $key }}" @endunless>{{ $d->day }}<small>{{ $d->lt(today()) ? '' : 'Full' }}</small></div>
                        @else
                            <button type="button" class="day" data-date="{{ $key }}" aria-label="{{ $d->format('j F') }}, {{ $left }} rooms left">{{ $d->day }}<small class="{{ $left <= 1 ? 'few' : '' }}">{{ $left }} left</small></button>
                        @endif
                    @endfor
                </div>
                <div class="legend"><span><i style="background:#fff"></i>Available (rooms left)</span><span><i style="background:#F1F7E5"></i>Fully booked</span><span><i style="background:var(--orange)"></i>Your stay</span></div>
                <p class="xs muted" style="margin:8px 0 0">Click your check-in day, then your check-out day.</p>
                <div class="field" style="margin:16px 0 0"><label for="customer_note">Notes for caretakers (optional)</label>
                    <textarea id="customer_note" name="customer_note" placeholder="Food, medicine, walking routine…">{{ old('customer_note') }}</textarea></div>
            </div>
            <a class="link" href="{{ route('hotel.index') }}" style="align-self:flex-start">‹ Change room</a>
        </div>

        <aside class="card sticky">
            <div class="img-ph ph" style="height:130px;margin-bottom:14px;background-image:url('{{ pp_photo('cat-bed', 600) }}')" aria-hidden="true"></div>
            <h3>Your stay</h3>
            <div class="sum-row"><span>Room</span><b>{{ $roomType->name }}</b></div>
            <div class="sum-row"><span>Dates</span><b data-stay-dates>Not selected</b></div>
            <div class="sum-row"><span>Price</span><b>{{ ks($roomType->price_per_night) }} × nights</b></div>
            <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b data-stay-total>0 Ks</b></div>
            <div class="deposit-box"><div><small>Deposit due now (30%)</small><b data-stay-deposit>0 Ks</b></div><span aria-hidden="true">→</span></div>
            <button class="btn btn-primary btn-block" type="submit" @disabled($pets->isEmpty())>Create resort booking <span class="arrow" aria-hidden="true"></span></button>
            <p class="xs muted" style="margin:10px 0 0">Remaining 70% is paid in cash at check-in. Bring your pet’s vaccination record.</p>
        </aside>
    </form>
</section>
@endsection
