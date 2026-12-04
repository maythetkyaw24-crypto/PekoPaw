{{--
  Page heading band used by every customer screen.
  @include('partials.page-hero', ['crumbs' => [['Shop', route('shop.index')], ['Cart']], 'eyebrow' => '…', 'title' => 'Your <em>cart</em>', 'sub' => '…', 'steps' => [...], 'step' => 1, 'stepLinks' => [0 => url] (see App\\Support\\Wizard), 'aside' => '<a …>',
                           'photo' => pp_photo('key'), 'photo2' => pp_photo('key'), 'photoNote' => ['Small label', 'Text']])  ← v3 optional arch photos
--}}
@php
    // v6: every section gets its own header look (shape of the photo, background accent, icon tile)
    $phRoute = optional(request()->route())->getName() ?? '';
    $look = $look ?? (function ($rn) {
        foreach (['dashboard' => 'home', 'spa.' => 'spa', 'hotel.' => 'hotel', 'cart.' => 'cart', 'checkout.' => 'cart',
                  'history' => 'orders', 'account.orders.' => 'orders', 'orders.' => 'orders', 'pay.' => 'orders',
                  'profile' => 'profile', 'pets.' => 'profile', 'addresses.' => 'profile', 'account.notifications' => 'notify',
                  'account.bookings.' => 'booking', 'bookings.' => 'booking', 'shop.show' => 'product'] as $prefix => $l) {
            if (str_starts_with($rn, $prefix)) return $l;
        }
        return 'plain';
    })($phRoute);
    $phIcons = [
        'cart' => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
        'orders' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'notify' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'booking' => '<path d="M3 8.5V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2.5a2.5 2.5 0 0 0 0-5Z"/><path d="M14 4v14" stroke-dasharray="2 2.5"/>',
        'product' => '<path d="M5 8h14l-1.2 11.2a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
        'spa' => '<path d="M12 3c2.5 3 4 5.4 4 7.5a4 4 0 0 1-8 0C8 8.4 9.5 6 12 3z"/><path d="M5 15c1.5 3 4 5 7 5s5.5-2 7-5"/>',
        'hotel' => '<path d="M3 18V8M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>',
    ];
@endphp
<section class="page-hero ph-look-{{ $look }} {{ ! empty($photo) ? 'page-hero-photo' : '' }}" @if (! empty($live)) data-live="{{ $live }}" @endif>
    <div class="container">
        <div class="row between" style="align-items:flex-end">
            <div style="flex:1 1 520px">
                @php
                    // Guests have no dashboard – their breadcrumb starts at Home.
                    if (! empty($crumbs) && ! auth()->check() && ($crumbs[0][0] ?? '') === 'Dashboard') $crumbs[0] = ['Home', route('home')];
                @endphp
                @if (! empty($crumbs))
                    <nav class="crumbs" aria-label="Breadcrumb">
                        @foreach ($crumbs as $i => $c)
                            @if ($i)<span aria-hidden="true">/</span>@endif
                            @if (! empty($c[1]))<a href="{{ $c[1] }}">{{ $c[0] }}</a>@else{{ $c[0] }}@endif
                        @endforeach
                    </nav>
                @endif
                @if (! empty($eyebrow))<span class="eyebrow">{{ $eyebrow }}</span>@endif
                <h1>{!! $title !!}</h1>
                @if (! empty($sub))<p>{{ $sub }}</p>@endif
            </div>
            @if (! empty($aside)){!! $aside !!}@endif
            @if (empty($photo) && empty($aside) && isset($phIcons[$look]))
                <div class="ph-icon" aria-hidden="true">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $phIcons[$look] !!}</svg>
                    <span class="ph-icon-paw"><svg viewBox="0 0 64 64" fill="currentColor"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg></span>
                </div>
            @endif
            @if (! empty($photo))
                <div class="ph-art" aria-hidden="true">
                    <div class="ph-ring"></div>
                    @if ($look === 'spa')<i class="ph-bubble"></i><i class="ph-bubble"></i><i class="ph-bubble"></i>@endif
                    <div class="ph-arch" style="background-image:url('{{ $photo }}')"></div>
                    @if (! empty($photo2))<div class="ph-small" style="background-image:url('{{ $photo2 }}')"></div>@endif
                    @if (! empty($photoNote))<div class="ph-note"><small>{{ $photoNote[0] }}</small><b>{{ $photoNote[1] }}</b></div>@endif
                </div>
            @endif
        </div>
        @if (! empty($steps))
            {{-- Earlier steps are links (go back & change); the current and later steps are locked. --}}
            <ol class="stepper" aria-label="Steps">
                @foreach ($steps as $n => $label)
                    @php($pos = $n + 1)
                    @php($cur = $step ?? 1)
                    @if ($pos < $cur && ! empty($stepLinks[$n]))
                        <li class="done"><a href="{{ $stepLinks[$n] }}" title="Go back to {{ $label }}"><i><span>{{ $pos }}</span></i>{{ $label }}</a></li>
                    @elseif ($pos < $cur)
                        <li class="done"><i><span>{{ $pos }}</span></i>{{ $label }}</li>
                    @elseif ($pos === $cur)
                        <li class="now" aria-current="step"><i><span>{{ $pos }}</span></i>{{ $label }}</li>
                    @else
                        <li class="locked" aria-disabled="true" title="Complete the current step first"><i><span>{{ $pos }}</span></i>{{ $label }}</li>
                    @endif
                @endforeach
            </ol>
        @endif
    </div>
</section>
