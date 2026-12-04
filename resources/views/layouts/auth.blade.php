<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Peko Paw</title>
    @include('partials.meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500..700&family=Plus+Jakarta+Sans:ital,wght@0,400..800;1,400..700&family=Noto+Sans+Myanmar:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/peko.css') }}?v={{ @filemtime(public_path('css/peko.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}?v={{ @filemtime(public_path('css/motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-v6.css') }}?v={{ @filemtime(public_path('css/ui-v6.css')) }}">
    <style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>{{-- v5: page-change fade (inline so the browser sees it before the first frame) --}}
    <script>['pagereveal','pageswap'].forEach(function(n){addEventListener(n,function(e){var t=e.viewTransition;if(t){[t.ready,t.finished,t.updateCallbackDone].forEach(function(q){q&&q.catch(function(){})})}})})</script>{{-- v6: a skipped page fade is harmless – keep the console clean --}}
</head>
{{-- v3 – sign in / create account: welcome panel (v6: soft lime) with the Peko Paw logo on the left, the form on the right.
     On phones the panel becomes a short band above the form. --}}
@php
    $isRegister = request()->routeIs('register');
    $side = request()->routeIs('two-factor.*')   // v3 2FA code page
        ? ['Almost there!', 'For your safety, admin sign-in needs a second step: the code we just e-mailed you.', route('home'), 'Back to the shop']
        : ($isRegister
        ? ['Welcome back!', 'Already have a Peko Paw account? Sign in to see your pets, orders and bookings.', route('login'), 'Sign in']
        : (request()->routeIs('login')
            ? ['Hello, Friend!', 'New to Peko Paw? Create an account and book a cozy stay for your pet.', route('register'), 'Register']
            : ['Hello, Friend!', 'Remembered your password? Go back and sign in.', route('login'), 'Sign in']));
@endphp
<body class="au-body">
<div class="au-bg" aria-hidden="true">
    @foreach ([[8, 14, -20, 46], [86, 10, 25, 34], [92, 62, -10, 52], [4, 78, 30, 38], [48, 92, 15, 28], [62, 4, -8, 26]] as [$x, $y, $r, $s])
        <svg class="au-paw" style="left:{{ $x }}%;top:{{ $y }}%;width:{{ $s }}px;transform:rotate({{ $r }}deg)" viewBox="0 0 64 64"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg>
    @endforeach
</div>

<header class="au-top">
    <a class="au-back" href="{{ route('home') }}">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        <span>Back to Peko Paw</span>
    </a>
    <span class="au-hours-top">{{ config('shop.hours') }}</span>
</header>

<main class="au-wrap">
    <div class="au-card">
        <aside class="au-side">
            <a class="au-logo" href="{{ route('home') }}" aria-label="Peko Paw – home">
                <img src="{{ asset('images/logo.jpg') }}" alt="Peko Paw – Pet Care &amp; Pet Hotel" width="1280" height="853">
                <span class="au-pawpop" aria-hidden="true"><i></i><i></i><i></i><i></i></span>{{-- v6: little paws pop up around the logo --}}
            </a>
            <div class="au-side-text">
                <h2>{{ $side[0] }}</h2>
                <p>{{ $side[1] }}</p>
                <a class="btn au-switch-btn" href="{{ $side[2] }}">{{ $side[3] }}</a>
            </div>
            <div class="au-pets" aria-hidden="true">
                <span style="background-image:url('{{ pp_photo('green-bandana', 240) }}')"></span>
                <span style="background-image:url('{{ pp_photo('kitten-paw', 240) }}')"></span>
                <span style="background-image:url('{{ pp_photo('happy-run', 240) }}')"></span>
                <small>Shop · Spa · Pet hotel</small>
            </div>
        </aside>

        <section class="au-main">
            @include('partials.flash')
            @yield('content')
        </section>
    </div>
    <p class="au-foot">© {{ date('Y') }} Peko Paw · {{ config('shop.address') }}</p>
</main>
<script src="{{ asset('js/forms.js') }}?v={{ @filemtime(public_path('js/forms.js')) }}" defer></script>
<script src="{{ asset('js/motion.js') }}?v={{ @filemtime(public_path('js/motion.js')) }}" defer></script>
<script src="{{ asset('js/ui-v6.js') }}?v={{ @filemtime(public_path('js/ui-v6.js')) }}" defer></script>
</body>
</html>
