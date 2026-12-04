<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.realtime-head')
    <title>@yield('title', 'Pet Care & Pet Hotel') · Peko Paw</title>
    @include('partials.meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500..700&family=Plus+Jakarta+Sans:ital,wght@0,400..800;1,400..700&family=Noto+Sans+Myanmar:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/peko.css') }}?v={{ @filemtime(public_path('css/peko.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}?v={{ @filemtime(public_path('css/motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-v6.css') }}?v={{ @filemtime(public_path('css/ui-v6.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/mascot.css') }}?v={{ @filemtime(public_path('css/mascot.css')) }}">
    <style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>{{-- v5: page-change fade (inline so the browser sees it before the first frame) --}}
    <script>['pagereveal','pageswap'].forEach(function(n){addEventListener(n,function(e){var t=e.viewTransition;if(t){[t.ready,t.finished,t.updateCallbackDone].forEach(function(q){q&&q.catch(function(){})})}})})</script>{{-- v6: a skipped page fade is harmless – keep the console clean --}}
    @stack('head')
</head>
<body id="top" class="@yield('body_class')">
<div class="announce" id="pp-announce">
    <span>Holiday hotel booking is now open — <a href="{{ route('hotel.index') }}">reserve early</a></span>
    <span>{{ config('shop.hours') }}</span>
    <button type="button" class="announce-x" data-announce-close aria-label="Close this message"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
</div>
{{-- v6: stays closed (on this browser) until the message changes --}}
<script>try{var ppA=document.getElementById('pp-announce');if(localStorage.getItem('pp-announce-closed')===ppA.textContent.replace(/\s+/g,' ').trim())ppA.hidden=true}catch(e){}</script>

<header class="site-header">
    <div class="container">
        @include('partials.logo')

        @php
            $links = auth()->check()
                ? [['dashboard', 'Dashboard', 'dashboard'], ['shop.index', 'Shop', 'shop.*'], ['spa.index', 'Spa', 'spa.*'], ['hotel.index', 'Pet Hotel', 'hotel.*'], ['history', 'Order history', 'history']]
                : [['home', 'Home', 'home'], ['shop.index', 'Shop', 'shop.*'], ['spa.index', 'Spa', 'spa.*'], ['hotel.index', 'Pet Hotel', 'hotel.*'], ['history', 'Order history', 'history']];
        @endphp
        <nav id="main-nav" class="nav" aria-label="Main">
            @foreach ($links as [$route, $text, $pattern])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $text }}</a>
            @endforeach
        </nav>

        <div class="header-tools">
            <form class="search" method="GET" action="{{ route('shop.index') }}" role="search">
                <label for="site-search" class="sr-only">Search products</label>
                <input id="site-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search products…">
            </form>
            {{-- v5: cart icon (the badge shows how many items) --}}
            <a class="pill-btn icon-only cart-btn" href="{{ route('cart.index') }}" data-cart-link data-summary="{{ route('cart.summary') }}" aria-label="Cart, {{ $cartCount ?? 0 }} {{ ($cartCount ?? 0) === 1 ? 'item' : 'items' }}" title="Cart">
                <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2.2l2.1 10.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L20.6 8H6.1"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></svg>
                <span class="count" data-cart-count @if (($cartCount ?? 0) < 1) hidden @endif>{{ $cartCount ?? 0 }}</span>
            </a>
            @auth
                {{-- Notification bell (top-right, next to cart and profile) --}}
                <details class="user-menu notif-bell" data-live="hdr-bell">
                    <summary class="pill-btn icon-only {{ ($unreadNotices ?? 0) > 0 ? 'has-unread' : '' }}" aria-label="Notifications{{ ($unreadNotices ?? 0) ? ', '.$unreadNotices.' unread' : '' }}">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if (($unreadNotices ?? 0) > 0)<span class="count">{{ $unreadNotices > 9 ? '9+' : $unreadNotices }}</span>@endif
                    </summary>
                    <div class="menu notif-menu">
                        <div class="notif-head">
                            <b>Notifications</b>
                            @if (($unreadNotices ?? 0) > 0)
                                <form method="POST" action="{{ route('account.notifications.read') }}">@csrf<button type="submit" class="link-btn">Mark all read</button></form>
                            @endif
                        </div>
                        @forelse ($latestNotices ?? [] as $n)
                            <a href="{{ $n->data['url'] ?? route('account.notifications') }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                                <span><b>{{ $n->data['title'] ?? 'Notice' }}</b>
                                    <small>{{ \Illuminate\Support\Str::limit($n->data['message'] ?? '', 70) }}</small>
                                    <small class="when">{{ $n->created_at->diffForHumans() }}</small></span>
                            </a>
                        @empty
                            <p class="xs muted" style="margin:8px 12px 12px">No notifications yet.</p>
                        @endforelse
                        <a href="{{ route('account.notifications') }}" class="notif-all">View all notifications</a>
                    </div>
                </details>
                <details class="user-menu" data-live="hdr-user">
                    <summary class="pill-btn" aria-label="Account menu">
                        <span class="avatar" aria-hidden="true">{{ collect(explode(' ', auth()->user()->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                        {{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}
                    </summary>
                    <div class="menu">
                        <a href="{{ route('dashboard') }}">Dashboard</a>
                        <a href="{{ route('profile') }}">Profile management</a>
                        <a href="{{ route('history') }}">Order history</a>
                        <a href="{{ route('account.notifications') }}">Notifications @if (($unreadNotices ?? 0) > 0)<span class="badge badge-pending badge-plain">{{ $unreadNotices }}</span>@endif</a>
                        @if (auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">Admin panel</a>@endif
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
                    </div>
                </details>
            @else
                <a class="pill-btn" href="{{ route('login') }}">Sign in</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Create account</a>
            @endauth
            <button class="pill-btn menu-toggle" type="button" data-menu-toggle aria-controls="main-nav" aria-expanded="false" aria-label="Open menu">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</header>

<main>
    @hasSection('hero')
        @yield('hero')
    @endif
    <div class="container" style="padding-top:22px">@include('partials.flash')</div>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div class="cols">
            <div>
                @include('partials.logo', ['class' => 'logo-footer'])
                <p style="margin-top:14px">Shop, spa and luxury hotel care for your pets — all in one place.</p>
                <div class="socials"><a href="#top">Facebook</a><a href="#top">Instagram</a><a href="#top">TikTok</a></div>
            </div>
            <div>
                <h4>Shop</h4>
                <a href="{{ route('shop.index', ['pet' => 'Dog']) }}">Dog</a>
                <a href="{{ route('shop.index', ['pet' => 'Cat']) }}">Cat</a>
                <a href="{{ route('shop.index') }}">All products</a>
            </div>
            <div>
                <h4>Services</h4>
                <a href="{{ route('hotel.index') }}">Pet Hotel</a>
                <a href="{{ route('spa.index') }}">Pet Spa</a>
                <a href="{{ route('shop.index') }}">Pet Food &amp; Toys Shop</a>
            </div>
            <div>
                <h4>My account</h4>
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('history') }}">Order history</a>
                <a href="{{ route('profile') }}">Profile</a>
            </div>
            <div>
                <h4>Visit us</h4>
                <p style="margin:0 0 8px">{{ config('shop.address') }}</p>
                <p style="margin:0 0 8px">{{ config('shop.hours') }}<br>Hotel check-in 24/7</p>
                <p style="margin:0">{{ config('shop.phone') }}<br>{{ config('shop.email') }}</p>
            </div>
        </div>
        <div class="wordmark" aria-hidden="true">Peko Paw</div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} Peko Paw. All rights reserved.</span>
            <span><a href="#top">Privacy</a><a href="#top">Terms</a><a href="#top">Cookies</a></span>
        </div>
    </div>
</footer>

<a class="back-top" href="#top" aria-label="Back to top">↑</a>
<script src="{{ asset('js/forms.js') }}?v={{ @filemtime(public_path('js/forms.js')) }}" defer></script>
<script src="{{ asset('js/peko.js') }}?v={{ @filemtime(public_path('js/peko.js')) }}"></script>
<script src="{{ asset('js/nav.js') }}?v={{ @filemtime(public_path('js/nav.js')) }}" defer></script>
<script src="{{ asset('js/cart.js') }}?v={{ @filemtime(public_path('js/cart.js')) }}" defer></script>
@auth<script src="{{ asset('js/realtime.js') }}?v={{ @filemtime(public_path('js/realtime.js')) }}" defer></script>@endauth
<script src="{{ asset('js/motion.js') }}?v={{ @filemtime(public_path('js/motion.js')) }}" defer></script>
<script src="{{ asset('js/ui-v6.js') }}?v={{ @filemtime(public_path('js/ui-v6.js')) }}" defer></script>
@unless (request()->routeIs('home'))<div class="peko-cat peko-cat-mini" data-peko-cat="mini" aria-hidden="true"></div>@endunless{{-- v6.1: Peko the cat --}}
<script src="{{ asset('js/mascot.js') }}?v={{ @filemtime(public_path('js/mascot.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
