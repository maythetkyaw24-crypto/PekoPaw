{{-- v6: premium 3D spa package card (used on Home and on the Spa page).
     @include('partials.spa-card', ['pk' => $package, 'i' => $loop->index, 'href' => url]) – the 2nd card ($i === 1) is the featured one. --}}
@php
    $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $pk->description))));
    $mins = (int) $pk->duration_minutes;
    $time = (intdiv($mins, 60) ? intdiv($mins, 60).' hr ' : '').($mins % 60 ? ($mins % 60).' min' : '');
@endphp
<article class="spa-card {{ $i === 1 ? 'featured' : '' }}" data-tilt>
    <div class="spa-face">
        <span class="spa-shine" aria-hidden="true"></span>
        @if ($i === 1)<span class="spa-ribbon">★ Most popular</span>@endif
        <div class="spa-top">
            <span class="spa-tag">{{ ['Essential', 'Best value', 'Luxury'][$i] ?? 'Package' }}</span>
            <span class="spa-time"><svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ trim($time) }}</span>
        </div>
        <h3>{{ $pk->name }}</h3>
        <div class="spa-price"><span class="big">{{ number_format($pk->price) }}</span><span class="unit">Ks</span></div>
        <ul class="spa-list">
            @foreach ($lines as $l)
                <li><span class="ck" aria-hidden="true"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg></span>{{ $l }}</li>
            @endforeach
        </ul>
        <a class="btn {{ $i === 1 ? 'btn-ghost' : 'btn-primary' }} btn-block spa-cta" href="{{ $href }}">Book {{ $pk->name }} <span class="arrow" aria-hidden="true"></span></a>
    </div>
</article>
