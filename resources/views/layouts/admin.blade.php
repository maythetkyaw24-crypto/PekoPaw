@php
    // Badge counts (work waiting for the admin) – cached 30 s, cleared on every admin event (v2.2)
    ['toConfirm' => $toConfirm, 'ordersToHandle' => $ordersToHandle, 'returnRequests' => $returnRequests,
        'pendingPayments' => $pendingPayments, 'lowStock' => $lowStock] = \App\Support\AdminAlerts::counts();
    $unlockRequests = \App\Support\AdminAlerts::counts()['unlockRequests'] ?? 0;
    // [title, count, url, hint, icon key, tone]
    $alerts = array_filter([
        ['Bookings to confirm', $toConfirm, route('admin.bookings.index', ['status' => 'pending']), 'Waiting for your confirmation', 'cal', 'amber'],
        ['Orders to process', $ordersToHandle, route('admin.orders.index'), 'Paid – pack or hand over', 'bag', 'green'],
        ['Return requests', $returnRequests, route('admin.orders.index', ['status' => 'return_requested']), 'Customers want to return items', 'undo', 'red'],
        ['Payments to verify', $pendingPayments, route('admin.payments.index'), 'Check the uploaded receipts', 'card', 'blue'],
        ['Low stock', $lowStock, route('admin.products.index', ['stock' => 'low']), 'Products running out', 'box', 'amber'],
        ['Unlock requests', $unlockRequests, route('admin.users.index', ['status' => 'locked']), 'Locked accounts asking for access', 'lock', 'red'],
    ], fn ($a) => $a[1] > 0);
    $alertTotal = array_sum(array_column($alerts, 1));

    $i = [ // 24px stroke icons
        'dash' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-7"/>',
        'bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
        'cal' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'bed' => '<path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4M2 18h20"/>',
        'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
        'grid' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
        'spark' => '<path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>',
        'door' => '<path d="M3 21h18M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17"/><path d="M14 12h.01"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'star' => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2-6.2 3.2L7 14.2 2 9.3l6.9-1z"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    ];
    $nav = [
        'Overview' => [
            ['admin.dashboard', 'Dashboard', 'admin.dashboard', null, 'dash'],
            ['admin.reports.index', 'Reports', 'admin.reports.*', null, 'chart'],
            ['admin.payments.index', 'Payments', 'admin.payments.*', $pendingPayments, 'card'],
            ['admin.payment-methods.index', 'Payment methods', 'admin.payment-methods.*', null, 'qr'],
        ],
        'Sales' => [
            ['admin.orders.index', 'Orders', 'admin.orders.*', $ordersToHandle + $returnRequests, 'bag'],
            ['admin.products.index', 'Products & stock', 'admin.products.*', $lowStock, 'box'],
            ['admin.categories.index', 'Categories', 'admin.categories.*', null, 'grid'],
        ],
        'Hotel & Spa' => [
            ['admin.bookings.index', 'All bookings', 'admin.bookings.*', $toConfirm, 'cal'],
            ['admin.schedule.spa', 'Spa schedule', 'admin.schedule.spa', null, 'clock'],
            ['admin.schedule.hotel', 'Hotel availability', 'admin.schedule.hotel', null, 'bed'],
            ['admin.spa.index', 'Spa packages & add-ons', 'admin.spa.*', null, 'spark'],
            ['admin.hotel.index', 'Room types & rooms', 'admin.hotel.*', null, 'door'],
        ],
        'Customers' => [
            ['admin.users.index', 'Users & pets', 'admin.users.*', $unlockRequests ?: null, 'users'],
            ['admin.reviews.index', 'Reviews', 'admin.reviews.*', null, 'star'],
        ],
    ];
    $me = auth()->user();
    $isDashboard = request()->routeIs('admin.dashboard');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.realtime-head')
    <title>@yield('title', 'Dashboard') · Peko Paw Admin</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400..800;1,400..700&family=Noto+Sans+Myanmar:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}?v={{ @filemtime(public_path('css/motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-v6.css') }}?v={{ @filemtime(public_path('css/ui-v6.css')) }}">
    <style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>{{-- v5: page-change fade (inline so the browser sees it before the first frame) --}}
    <script>['pagereveal','pageswap'].forEach(function(n){addEventListener(n,function(e){var t=e.viewTransition;if(t){[t.ready,t.finished,t.updateCallbackDone].forEach(function(q){q&&q.catch(function(){})})}})})</script>{{-- v6: a skipped page fade is harmless – keep the console clean --}}
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-content">Skip to content</a>
<div class="admin">
    <aside class="sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <div class="side-brand">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                <img class="brand-logo" src="{{ asset('images/logo-sm.jpg') }}" alt="Peko Paw" width="96" height="64">
                <span><b>Peko Paw</b><small>Admin</small></span>
            </a>
            <button class="side-close" type="button" data-menu-toggle aria-controls="admin-sidebar" aria-label="Close menu">×</button>
        </div>

        <nav class="side-nav" data-live="admin-nav">
            @foreach ($nav as $group => $links)
                <div class="side-group">
                    <p class="side-label">{{ $group }}</p>
                    <ul>
                        @foreach ($links as [$route, $text, $pattern, $count, $icon])
                            @php($on = request()->routeIs($pattern))
                            <li>
                                <a class="side-link {{ $on ? 'active' : '' }}" href="{{ route($route) }}" @if ($on) aria-current="page" @endif>
                                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $i[$icon] !!}</svg>
                                    <span>{{ $text }}</span>
                                    @if ($count)<span class="num" aria-label="{{ $count }} waiting">{{ $count }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="side-foot">
            <a class="side-profile" href="{{ route('admin.profile') }}" title="My profile">
                <span class="avatar" aria-hidden="true">@if ($me->avatarUrl())<img src="{{ $me->avatarUrl() }}" alt="">@else{{ $me->initial() }}@endif</span>
                <span class="who"><b>{{ $me->name }}</b><small>{{ $me->email }}</small></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="icon-btn" type="submit" title="Log out" aria-label="Log out">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                </button>
            </form>
        </div>
    </aside>

    <main class="admin-main {{ $isDashboard ? '' : 'no-top' }}" id="admin-content">
        @if ($isDashboard)
        <header class="admin-top">
            <button class="icon-btn menu-btn" type="button" data-menu-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open menu">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            @hasSection('topbar')
                <div class="top-title">@yield('topbar')</div>
            @endif

            <div class="top-right">
                @hasSection('top-actions')
                    <div class="top-actions">@yield('top-actions')</div>
                    <span class="top-divider" aria-hidden="true"></span>
                @endif
                <details class="bell" data-live="admin-bell">
                    <summary aria-label="Notifications{{ $alertTotal ? ', '.$alertTotal.' waiting' : '' }}" class="icon-btn {{ $alertTotal ? 'has-unread' : '' }}">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if ($alertTotal)<span class="dot">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</span>@endif
                    </summary>
                    <div class="bell-menu" role="menu">
                        <div class="bell-top">
                            <div>
                                <p class="bell-title">Notifications</p>
                                <p class="bell-sub">{{ $alertTotal ? $alertTotal.' '.\Illuminate\Support\Str::plural('item', $alertTotal).' waiting for you' : 'Nothing needs your attention' }}</p>
                            </div>
                            @if ($alertTotal)<span class="bell-total">{{ $alertTotal > 99 ? '99+' : $alertTotal }}</span>@endif
                        </div>
                        @if ($alerts)
                            <div class="bell-list">
                                @foreach ($alerts as [$text, $n, $url, $hint, $icon, $tone])
                                    <a class="bell-item" href="{{ $url }}" role="menuitem">
                                        <span class="bell-ic t-{{ $tone }}" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $i[$icon] !!}</svg></span>
                                        <span class="bell-text"><b>{{ $text }}</b><small>{{ $hint }}</small></span>
                                        <span class="bell-count t-{{ $tone }}">{{ $n }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="bell-empty">
                                <span class="bell-ic t-green" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                                <p><b>All caught up</b><small>New bookings, orders and payments will show up here.</small></p>
                            </div>
                        @endif
                        <a class="bell-foot" href="{{ route('admin.dashboard') }}" role="menuitem">Go to dashboard →</a>
                    </div>
                </details>
                <a class="top-user" href="{{ route('admin.profile') }}" title="My profile" aria-label="Open my profile">
                    <span class="top-avatar" aria-hidden="true">@if ($me->avatarUrl())<img src="{{ $me->avatarUrl() }}" alt="">@else{{ $me->initial() }}@endif</span>
                    <span class="top-user-text"><b>{{ $me->name }}</b><small>Administrator</small></span>
                    <svg class="top-user-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>
        </header>
        @endif

        @include('partials.flash')
        @yield('content')
    </main>
</div>
<div class="side-scrim" data-menu-toggle aria-controls="admin-sidebar" hidden></div>
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
<script src="{{ asset('js/nav.js') }}?v={{ @filemtime(public_path('js/nav.js')) }}" defer></script>
<script src="{{ asset('js/realtime.js') }}?v={{ @filemtime(public_path('js/realtime.js')) }}" defer></script>
<script src="{{ asset('js/motion.js') }}?v={{ @filemtime(public_path('js/motion.js')) }}" defer></script>
<script src="{{ asset('js/ui-v6.js') }}?v={{ @filemtime(public_path('js/ui-v6.js')) }}" defer></script>
<script>
    // Close the bell when clicking elsewhere; keep the scrim in sync with the mobile sidebar.
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details.bell[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
        var sb = document.getElementById('admin-sidebar'), scrim = document.querySelector('.side-scrim');
        if (sb && scrim) scrim.hidden = !sb.classList.contains('open');
    });
</script>
</body>
</html>
