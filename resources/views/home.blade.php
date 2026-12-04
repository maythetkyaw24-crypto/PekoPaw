@extends('layouts.app')
@section('title', 'A second home for your pet')
@section('body_class', 'is-landing')

{{-- v5 landing page: animated background, paw cursor, scroll animations, 3D spa cards, infinite product slider --}}
@push('head')
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ @filemtime(public_path('css/landing.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/landing.js') }}?v={{ @filemtime(public_path('js/landing.js')) }}" defer></script>
@endpush

@section('hero')
<div class="lp-sky" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span></div>
<section class="hero">
    <div class="lp-aurora" aria-hidden="true"><i></i><i></i><i></i></div>
    <canvas class="lp-canvas" data-lp-canvas aria-hidden="true"></canvas>
    <div class="container">
        <div>
            <span class="eyebrow">Pet care · Spa · Luxury hotel</span>
            <h1>A second <em class="lp-squig">home<svg viewBox="0 0 120 14" preserveAspectRatio="none" aria-hidden="true"><path d="M3 9 C 22 2, 40 13, 60 7 S 98 2, 117 8"/></svg></em> for the ones who love you most.</h1>
            <p class="lead">Premium food delivered to your door, gentle spa care, and a calm luxury stay — everything your pet needs, all in one place.</p>
            <div class="row" style="margin-top:24px">
                <a class="btn btn-primary" href="{{ route('hotel.index') }}">Book a stay <span class="arrow" aria-hidden="true"></span></a>
                <a class="btn btn-ghost" href="{{ route('shop.index') }}">Explore the shop</a>
            </div>
            <div class="row" style="margin-top:28px;padding-top:22px;border-top:1px solid var(--line)">
                <div class="avatars" aria-hidden="true">@foreach (['green-bandana', 'kitten-paw', 'spa-towel', 'kitten-grass'] as $av)<span style="background-image:url('{{ pp_photo($av, 120) }}')"></span>@endforeach</div>
                <div>
                    <b style="color:var(--text);font-size:14px">{{ number_format(max($petsServed, 12)) }}+ happy pets</b><br>
                    <span class="xs muted">Rated {{ $avgRating }} out of 5 from {{ number_format(max($reviewCount, 1)) }} reviews</span>
                </div>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="ring"></div>
            {{-- v6.1: Peko the chibi cat (public/js/mascot.js) instead of the two photos --}}
            <div class="peko-cat hero-cat" data-peko-cat="hero"></div>
            <div class="float" style="left:0;top:-8px"><small class="live">Live now</small><b>{{ $guestsTonight }} {{ \Illuminate\Support\Str::plural('guest', $guestsTonight) }} staying tonight</b></div>
            <div class="float" style="right:0;bottom:-4px"><small>Next spa slot</small>
                <b>@if ($nextSpa){{ $nextSpa->isToday() ? 'Today' : $nextSpa->format('D j M') }}, {{ $nextSpa->format('g:i A') }}@else Book online @endif</b></div>
        </div>
    </div>

    {{-- Booking bar: Pet Hotel / Spa --}}
    <div class="container">
        <div class="booking-bar">
            <div class="bb-tabs" role="tablist" aria-label="Booking type">
                <button type="button" class="active" data-bb-tab="hotel" role="tab" aria-selected="true">Pet Hotel</button>
                <button type="button" data-bb-tab="spa" role="tab" aria-selected="false">Spa</button>
            </div>
            <form method="GET" action="{{ $roomTypes->first() ? route('hotel.stay', $roomTypes->first()) : route('hotel.index') }}" data-bb-panel="hotel">
                <div class="bb-fields">
                    <div class="f"><label for="bb-in">Check-in</label><input id="bb-in" type="date" name="checkin" min="{{ today()->toDateString() }}"></div>
                    <div class="f"><label for="bb-out">Check-out</label><input id="bb-out" type="date" name="checkout" min="{{ today()->addDay()->toDateString() }}"></div>
                    <div class="f"><label for="bb-pet">Your pet</label>
                        <select id="bb-pet" name="pet">
                            @forelse ($myPets as $p)<option>{{ $p->name }} — {{ $p->animalCategory->name }}</option>@empty<option>Sign in to choose</option>@endforelse
                        </select></div>
                    <div class="f"><label for="bb-room">Room</label>
                        <select id="bb-room" name="room">
                            @foreach ($roomTypes as $t)<option value="{{ route('hotel.stay', $t) }}">{{ $t->name }}</option>@endforeach
                        </select></div>
                    <button class="btn btn-primary" type="submit">Check availability <span class="arrow" aria-hidden="true"></span></button>
                </div>
            </form>
            <form method="GET" action="{{ route('spa.pet') }}" data-bb-panel="spa" hidden>
                <div class="bb-fields" style="grid-template-columns:repeat(2,minmax(0,1fr)) auto">
                    <div class="f"><label for="bb-spa-pet">Your pet</label>
                        <select id="bb-spa-pet">@forelse ($myPets as $p)<option>{{ $p->name }} — {{ $p->animalCategory->name }}</option>@empty<option>Sign in to choose</option>@endforelse</select></div>
                    <div class="f"><label for="bb-pkg">Package</label>
                        <select id="bb-pkg">@foreach ($packages as $pk)<option>{{ $pk->name }} · {{ ks($pk->price) }}</option>@endforeach</select></div>
                    <button class="btn btn-primary" type="submit">Choose a time <span class="arrow" aria-hidden="true"></span></button>
                </div>
            </form>
        </div>
    </div>

    <div class="marquee" aria-hidden="true">
        <div class="track">
            @for ($i = 0; $i < 2; $i++)
                <span>Premium pet food</span><span>24/7 caretakers</span><span>Daily photo updates</span><span>Certified groomers</span><span>Private suites</span><span>Cats &amp; dogs welcome</span>
            @endfor
        </div>
    </div>
</section>
@endsection

@section('content')
{{-- What we offer --}}
<section class="section reveal" style="padding-top:60px">
    <div class="container">
        <div class="sec-head">
            <div><span class="eyebrow">What we offer</span><h2>Shop, pamper &amp; <em>stay</em> — one account.</h2></div>
            <p class="small" style="max-width:330px;margin:0">Three services that work together. Book a hotel stay and add a spa day, or set food to arrive the day your pet comes home.</p>
        </div>
        <div class="bento">
            <a class="ph" href="{{ route('hotel.index') }}" style="background-image:url('{{ pp_photo('cat-blanket', 900) }}')"><div class="shade"><div><small>01 — Pet hotel</small><h3>Luxury stays</h3><p>Private suites, 24/7 care and daily photo updates.</p></div><span class="go" aria-hidden="true">→</span></div></a>
            <a class="ph" href="{{ route('shop.index') }}" style="background-image:url('{{ pp_photo('corgi-shop', 900) }}')"><div class="shade"><div><small>02 — Shop</small><h3>Food &amp; supplies</h3><p>Products from trusted brands, delivered to you.</p></div><span class="go" aria-hidden="true">→</span></div></a>
            <a class="ph" href="{{ route('spa.pet') }}" style="background-image:url('{{ pp_photo('spa-scissors', 900) }}')"><div class="shade"><div><small>03 — Spa</small><h3>Spa care</h3><p>Gentle grooming by certified groomers.</p></div><span class="go" aria-hidden="true">→</span></div></a>
        </div>
    </div>
</section>

{{-- About --}}
<section class="band reveal">
    <div class="container about">
        <div class="about-art" aria-hidden="true">
            <div class="arch ph" style="background-image:url('{{ pp_photo('hero-cat-dog', 1000) }}')"></div>
            <div class="stamp"><b>8</b><small>Years of<br>caring</small></div>
        </div>
        <div>
            <span class="eyebrow">Welcome to Peko Paw</span>
            <h2 style="margin-top:12px">Care that feels like home, comfort that feels like <em>luxury</em>.</h2>
            <p class="small">Peko Paw started with one simple idea: pets deserve the same care and comfort we want for ourselves. Our caretakers and groomers treat every guest like family.</p>
            <div class="stats">
                <div><b>{{ max($petsServed, 12) }}+</b><span>Pets served</span></div>
                <div><b>24/7</b><span>Caretaker on duty</span></div>
                <div><b>{{ $avgRating }}</b><span>Average rating</span></div>
            </div>
            <ul class="promises">
                <li><i>i.</i>Vet on call for every hotel guest</li>
                <li><i>ii.</i>Rooms cleaned and sanitised twice a day</li>
                <li><i>iii.</i>Your pet’s own food and routine, followed exactly</li>
            </ul>
            <a class="btn btn-ghost" href="{{ auth()->check() ? route('pets.create') : route('register') }}">Create your pet’s profile <span class="arrow" aria-hidden="true"></span></a>
        </div>
    </div>
</section>

{{-- Shop by pet --}}
<section class="section reveal" style="padding-top:70px">
    <div class="container">
        <div class="sec-head">
            <div><span class="eyebrow">Peko Paw shop</span><h2>Shop by <em>pet</em></h2></div>
            <div class="tabs"><a class="active" href="{{ route('shop.index', ['pet' => 'Dog']) }}">Dog</a><a href="{{ route('shop.index', ['pet' => 'Cat']) }}">Cat</a></div>
        </div>
        <div class="circles">
            @foreach ($categories as $c)
                <a href="{{ route('shop.index', ['category' => $c->slug]) }}">
                    @php $catPhoto = ['food-treats' => 'corgi-shop', 'toys' => 'happy-run', 'grooming-supplies' => 'spa-towel', 'health-care' => 'care-hands', 'beds-accessories' => 'cat-bed'][$c->slug] ?? 'kitten-grass'; @endphp
                    <div class="img-ph ph" aria-hidden="true" style="background-image:url('{{ pp_photo($catPhoto, 400) }}')"></div>
                    <b>{{ $c->name }}</b><span>Shop now</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- Best sellers: infinite slider – drag / swipe, or let it move on by itself --}}
<section class="band reveal lp-products">
    <div class="container">
        <div class="sec-head">
            <div><span class="eyebrow">Best sellers</span><h2>Loved by pets <em>this week</em></h2></div>
            <a class="link" href="{{ route('shop.index') }}">View all products →</a>
        </div>
        @if ($products->isEmpty())
            <p class="muted">Products are coming soon.</p>
        @else
            <div class="lp-slider" data-lp-slider data-interval="3800" role="region" aria-roledescription="carousel" aria-label="Best-selling products">
                <div class="lp-stage" data-stage>
                    @foreach ($products as $product)
                        <div class="lp-slide" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $products->count() }}">
                            @include('partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>
                @if ($products->count() > 1)
                    <div class="lp-ctrl">
                        <button type="button" class="lp-arrow" data-lp-prev aria-label="Previous product"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
                        <div class="lp-dots">
                            @foreach ($products as $product)
                                <button type="button" class="lp-dot" aria-label="Show product {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="lp-pause" data-lp-pause aria-pressed="false" aria-label="Pause the product slider">
                            <svg class="i-pause" aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                            <svg class="i-play" aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
                        </button>
                        <button type="button" class="lp-arrow" data-lp-next aria-label="Next product"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg></button>
                    </div>
                    <span class="lp-hint">Drag or swipe the cards · tap a card to bring it to the front</span>
                    <span class="sr-only" aria-live="polite" data-lp-live></span>
                @endif
            </div>
        @endif
    </div>
</section>

{{-- Rooms & suites --}}
<section class="dark-band">
    <div class="container">
        <div class="sec-head">
            <div><span class="eyebrow">Peko Paw pet hotel</span><h2>Rooms &amp; <em>suites</em></h2></div>
            <div class="row">
                <button class="round-btn" type="button" data-scroll="-1" data-target="rooms" aria-label="Previous rooms">←</button>
                <button class="round-btn" type="button" data-scroll="1" data-target="rooms" aria-label="Next rooms">→</button>
            </div>
        </div>
        <div class="rooms" id="rooms">
            @foreach ($roomTypes as $i => $t)
                @php [$about, $features] = array_pad(explode("\n", (string) $t->description, 2), 2, ''); @endphp
                <article class="room-card">
                    @php $roomPhoto = optional($t->rooms->first(fn ($r) => $r->hasPhoto()))->photoSrc() ?? pp_photo(['cat-bed', 'cat-corgi-bed', 'cat-blanket'][$i % 3], 700); @endphp
                    <div class="img-ph ph" style="background-image:url('{{ $roomPhoto }}')"><span class="tag">{{ ['Standard', 'Deluxe', 'Luxury'][$i] ?? 'Suite' }}</span></div>
                    <div class="row between"><h3>{{ $t->name }}</h3><span class="price">{{ ks($t->price_per_night) }} <span class="xs" style="color:#D1E5A7">/ night</span></span></div>
                    <div class="feat">
                        <span>Up to {{ $t->max_pets }} {{ \Illuminate\Support\Str::plural('pet', $t->max_pets) }}</span>
                        @foreach (array_filter(array_map('trim', explode('·', $features))) as $f)<span>{{ $f }}</span>@endforeach
                    </div>
                    <a class="btn btn-ghost btn-sm" href="{{ route('hotel.stay', $t) }}">Book this room <span class="arrow" aria-hidden="true"></span></a>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- Spa packages: three equal cards with a 3D tilt and light reflection --}}
<section class="section reveal lp-spa" style="padding-top:80px">
    <div class="container">
        <div class="center" style="margin-bottom:40px">
            <span class="eyebrow">Peko Paw spa</span>
            <h2 style="margin-top:10px">Spa <em>packages</em></h2>
            <p class="small">Every package is done by certified groomers using gentle, pet-safe products.</p>
        </div>
        <div class="spa-grid">
            @foreach ($packages as $i => $pk)
                @include('partials.spa-card', ['pk' => $pk, 'i' => $i, 'href' => route('spa.pet')])   {{-- v6: same card as the Spa page --}}
            @endforeach
        </div>

        @if ($addons->isNotEmpty())
            <div class="card" style="margin-top:40px">
                <span class="eyebrow">À la carte</span>
                <div class="alacarte" style="margin-top:8px">
                    @foreach ($addons as $s)
                        <div><div class="t"><b>{{ $s->name }}</b><span>{{ ks($s->price) }}</span></div><span class="xs muted">{{ $s->description }} · {{ $s->duration_minutes }} min</span></div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

{{-- How it works --}}
<section class="band reveal">
    <div class="container about">
        <div class="about-art" aria-hidden="true"><div class="arch ph" style="border-radius:200px 200px 26px 26px;background-image:url('{{ pp_photo('cat-corgi-bed', 1000) }}')"></div></div>
        <div>
            <span class="eyebrow">How it works</span>
            <h2 style="margin-top:12px">Booking a stay, <em>made simple</em>.</h2>
            <ol class="howto" style="list-style:none;padding:0;margin:20px 0 0">
                <li><i>01</i><div><b>Create your pet’s profile</b><span>Breed, age, food, medicine and little habits — so we care for them the way you do.</span></div></li>
                <li><i>02</i><div><b>Choose a room or service</b><span>Pick a suite, a spa package or both. See live availability and price instantly.</span></div></li>
                <li><i>03</i><div><b>Pay a 30% deposit</b><span>Pay with KBZPay, AYA Pay or Visa and get your booking token straight away.</span></div></li>
                <li><i>04</i><div><b>Drop off &amp; get daily updates</b><span>Show your token at the counter, pay the rest, and enjoy photos and notes every day.</span></div></li>
            </ol>
        </div>
    </div>
</section>

{{-- Reviews --}}
<section class="section reveal" style="padding-top:80px">
    <div class="container">
        <div class="about">
            <div class="about-art" style="height:340px" aria-hidden="true"><div class="arch ph" style="height:320px;width:80%;background-image:url('{{ pp_photo('care-hands', 1000) }}')"></div></div>
            <div>
                <span class="eyebrow">What pet parents say</span>
                <div class="quote-mark" aria-hidden="true" style="margin-top:24px">“</div>
                @forelse ($reviews as $r)
                    <div data-slide @if (! $loop->first) hidden @endif>
                        <p class="quote">{{ $r->comment }}</p>
                        <b style="color:var(--text);font-size:14px">{{ $r->user->name }}</b><br>
                        <span class="xs" style="color:var(--orange-text);font-weight:600">{{ $r->product->name }} · {{ $r->rating }}/5</span>
                    </div>
                @empty
                    <p class="quote">Luna came home calm and happy. The daily photos made our whole trip so much less stressful.</p>
                @endforelse
                @if ($reviews->count() > 1)
                    <div class="row" style="margin-top:16px">
                        <button class="icon-btn" type="button" data-slide-go="-1" aria-label="Previous review">←</button>
                        <button class="icon-btn" type="button" data-slide-go="1" aria-label="Next review">→</button>
                        <span class="xs muted" data-slide-count>1 / {{ $reviews->count() }}</span>
                    </div>
                @endif
            </div>
        </div>
        <div class="rating-cards">
            <div><b>{{ $avgRating }}</b><span>Shop rating</span></div>
            <div><b>4.8</b><span>Spa rating</span></div>
            <div><b>4.7</b><span>Hotel rating</span></div>
            <div><b>{{ number_format(max($reviewCount, 1)) }}+</b><span>Verified reviews</span></div>
        </div>
    </div>
</section>

{{-- Gallery --}}
<section class="band reveal">
    <div class="container">
        <div class="sec-head"><div><span class="eyebrow">Life at Peko Paw</span><h2>Moments from our <em>guests</em></h2></div><a class="link" href="#top">Follow @pekopaw →</a></div>
        <div class="gallery" aria-hidden="true">
            @foreach (['hero-dogs', 'kitten-grass', 'spa-scissors', 'cat-blanket', 'green-bandana', 'cat-corgi-bed', 'kitten-paw'] as $g)<div class="img-ph ph" style="background-image:url('{{ pp_photo($g, 700) }}')"></div>@endforeach
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="section reveal" style="padding-top:70px">
    <div class="container about" style="align-items:start">
        <div>
            <span class="eyebrow">FAQ</span>
            <h2 style="margin-top:12px">Questions, <em>answered</em>.</h2>
            <p class="small">Can’t find what you need? Our team replies within an hour during opening times.</p>
            <a class="btn btn-ghost btn-sm" href="mailto:{{ config('shop.email') }}">Contact us <span class="arrow" aria-hidden="true"></span></a>
        </div>
        <div class="faq">
            <details open><summary>What does my pet need for a hotel stay?</summary><p>An up-to-date vaccination record, their usual food (or choose ours) and any medicine. You can add these notes to your pet’s profile before check-in.</p></details>
            <details><summary>Can I see my pet during the stay?</summary><p>Yes — every guest gets daily photo updates, and Royal Suite guests have a private video call each day.</p></details>
            <details><summary>Can I add a spa service to a hotel stay?</summary><p>Of course. Book the stay, then book a spa package for any day during the stay.</p></details>
            <details><summary>What is your cancellation policy?</summary><p>Cancel for free up to {{ config('shop.free_cancel_hours') }} hours before your booking and your 30% deposit is refunded. After that the deposit is kept. Shop orders are paid in full and cannot be cancelled.</p></details>
            <details><summary>Which payment methods can I use?</summary><p>KBZPay, AYA Pay and Visa. Bookings need a 30% deposit online; the remaining 70% is paid at the counter.</p></details>
        </div>
    </div>
</section>

{{-- Brands --}}
<section class="section reveal" style="padding-top:10px">
    <div class="container">
        <div class="center"><span class="eyebrow">Trusted brands in our shop</span></div>
        <div class="brands" style="margin-top:20px"><span>Royal Paws</span><span>Purrfect</span><span>Wildbite</span><span>Nutri Pet</span><span>Furluxe</span><span>Happy Tail</span></div>
    </div>
</section>

{{-- Newsletter --}}
<section class="section reveal">
    <div class="container">
        <div class="cta">
            <span class="eyebrow" style="color:#EDF9D3">Newsletter</span>
            <h2 style="margin-top:12px">Stay in <em>touch</em>.</h2>
            <p style="max-width:420px;margin:0">Pet care tips and early access to holiday hotel booking — straight to your inbox.</p>
            <form onsubmit="this.querySelector('button').textContent='Subscribed ✓';return false;">
                <label for="nl-email" class="sr-only">Your email address</label>
                <input id="nl-email" type="email" placeholder="Your email address" required>
                <button class="btn btn-primary btn-sm" type="submit">Subscribe</button>
            </form>
            <p class="xs" style="margin:10px 0 0;color:#EDF9D3">No spam. Unsubscribe any time.</p>
        </div>
    </div>
</section>
@endsection
