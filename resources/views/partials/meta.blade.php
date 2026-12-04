{{-- v6: browser-tab icon, phone home-screen icon, and the preview card shown when a link is shared
     on Facebook / Viber / Telegram. A page can set @section('og_image', url) and @section('meta_description', text). --}}
@php
    $ppTitle = trim(strip_tags($__env->yieldContent('title', 'Pet Care & Pet Hotel'))) . ' · Peko Paw';
    $ppDesc = trim(strip_tags($__env->yieldContent('meta_description'))) ?: 'Pet food and supplies, gentle spa grooming and a cozy pet hotel in Yangon. Shop and book online at Peko Paw.';
    $ppImage = trim($__env->yieldContent('og_image')) ?: asset('images/brand/og-image.jpg');
@endphp
    <meta name="description" content="{!! $ppDesc !!}">
    <meta name="theme-color" content="#FAFBF5">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Peko Paw">
    <meta property="og:title" content="{!! $ppTitle !!}">
    <meta property="og:description" content="{!! $ppDesc !!}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ppImage }}">
    <meta property="og:image:alt" content="Peko Paw: pet shop, spa and pet hotel">
    <meta name="twitter:card" content="summary_large_image">
