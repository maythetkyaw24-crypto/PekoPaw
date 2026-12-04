@extends('layouts.app')
@section('title', 'Pet hotel')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Pet Hotel']],
        'eyebrow' => 'Peko Paw pet hotel',
        'title' => 'A safe, comfortable stay while you’re <em>away</em>',
        'photo' => pp_photo('hero-cat-dog', 900), 'photo2' => pp_photo('cat-bed', 400), 'photoNote' => ['Every stay includes', 'Meal · Photo · Play'],
        ] + \App\Support\Wizard::hotel(1, null, $modifying) + [
    ])
@endsection

@section('content')
@include('hotel._modifying')
<section class="section">
    <div class="container about" style="gap:40px">
        <div class="about-art" style="height:300px" aria-hidden="true"><div class="arch ph" style="height:290px;width:90%;border-radius:200px 200px 26px 26px;background-image:url('{{ pp_photo('cat-corgi-bed', 900) }}')"></div></div>
        <div>
            <span class="eyebrow">Stay with us</span>
            <h2 style="margin-top:10px">24/7 caretakers, daily walks and <em>photo updates</em>.</h2>
            <p class="small">Every guest gets supervision around the clock, their own feeding schedule, daily walks and a photo update every day — so you can relax while you’re away.</p>
            <div class="grid g3" style="gap:10px">
                <div class="card" style="padding:14px"><b style="color:var(--text)">Check-in</b><br><span class="xs muted">from 12:00 PM</span></div>
                <div class="card" style="padding:14px"><b style="color:var(--text)">Check-out</b><br><span class="xs muted">by 11:00 AM</span></div>
                <div class="card" style="padding:14px"><b style="color:var(--text)">Vaccines</b><br><span class="xs muted">record required</span></div>
            </div>
        </div>
    </div>

    <div class="container" style="margin-top:50px">
        <div class="sec-head">
            <div><span class="eyebrow">Step 1</span><h2>Choose a room <em>type</em></h2></div>
            <p class="small" style="max-width:330px;margin:0">Only rooms with space are bookable. A 30% deposit is paid when you book, the rest at check-in.</p>
        </div>
        <div class="grid g3">
            @foreach ($roomTypes as $i => $t)
                @php [$about, $features] = array_pad(explode("\n", (string) $t->description, 2), 2, ''); @endphp
                <article class="card svc-card">
                    @php $roomPhoto = optional($t->rooms->first(fn ($r) => $r->hasPhoto()))->photoSrc() ?? pp_photo(['cat-bed', 'cat-corgi-bed', 'cat-blanket'][$i % 3], 700); @endphp
                    <div class="img-ph ph" style="height:190px;position:relative;background-image:url('{{ $roomPhoto }}')"><span class="tag" style="position:absolute;top:14px;left:14px">{{ ['Standard', 'Deluxe', 'Luxury'][$i] ?? 'Suite' }}</span></div>
                    <div class="in">
                        <div class="row between"><h3 style="margin:0">{{ $t->name }}</h3>
                            <span class="badge {{ $t->free_tonight ? 'badge-paid' : 'badge-cancelled' }}">{{ $t->free_tonight }} of {{ $t->rooms_count }} free tonight</span></div>
                        <p class="small" style="margin:0">{{ $about }}</p>
                        <div class="chips" style="gap:6px;margin:6px 0">
                            <span class="badge badge-plain">Up to {{ $t->max_pets }} {{ \Illuminate\Support\Str::plural('pet', $t->max_pets) }}</span>
                            @foreach (array_filter(array_map('trim', explode('·', $features))) as $f)<span class="badge badge-plain">{{ $f }}</span>@endforeach
                        </div>
                        <div class="row between" style="margin-top:auto">
                            <span><b style="font:800 22px var(--sans);color:var(--orange-text)">{{ ks($t->price_per_night) }}</b> <span class="xs muted">/ night</span></span>
                            <a class="btn btn-primary btn-sm" href="{{ route('hotel.stay', $t) }}">Select room <span class="arrow" aria-hidden="true"></span></a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="card table-wrap" style="margin-top:30px">
            <h3>Compare rooms</h3>
            <table>
                <thead><tr><th>&nbsp;</th>@foreach ($roomTypes as $t)<th>{{ $t->name }}</th>@endforeach</tr></thead>
                <tbody>
                    <tr><td><b>Price / night</b></td>@foreach ($roomTypes as $t)<td>{{ ks($t->price_per_night) }}</td>@endforeach</tr>
                    <tr><td><b>Pets per room</b></td>@foreach ($roomTypes as $t)<td>Up to {{ $t->max_pets }}</td>@endforeach</tr>
                    <tr><td><b>Rooms</b></td>@foreach ($roomTypes as $t)<td>{{ $t->rooms_count }}</td>@endforeach</tr>
                    <tr><td><b>Daily photos</b></td>@foreach ($roomTypes as $t)<td>✓</td>@endforeach</tr>
                    <tr><td><b>Deposit</b></td>@foreach ($roomTypes as $t)<td>30% when booking</td>@endforeach</tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
