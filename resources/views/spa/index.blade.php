@extends('layouts.app')
@section('title', 'Pet spa – packages & services')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Home', route('home')], ['Spa']],
        'eyebrow' => 'Peko Paw spa',
        'title' => 'Gentle grooming by <em>certified groomers</em>',
        'sub' => 'Choose a package, add extra care if you like, then pick a date and time. A 30% deposit holds your slot.',
        'photo' => pp_photo('spa-towel', 900), 'photo2' => pp_photo('spa-scissors', 400), 'photoNote' => ['Certified groomers', 'Pet-safe products'],
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="container">
        @guest
            <div class="alert alert-info" style="margin-bottom:20px">Look around freely – you only need an account when you book. <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create a free account</a>.</div>
        @endguest

        <div class="sec-head">
            <div><span class="eyebrow">Packages</span><h2>Spa <em>packages</em></h2></div>
            <p class="small" style="max-width:330px;margin:0">Open daily {{ config('shop.spa.open', '09:00') }}–{{ config('shop.spa.close', '18:00') }}. Dogs &amp; cats of every size.</p>
        </div>
        {{-- v6: the same premium 3D cards as the Home page --}}
        <div class="spa-grid spa-page-grid">
            @foreach ($packages as $i => $pk)
                @include('partials.spa-card', ['pk' => $pk, 'i' => $i, 'href' => route('spa.pet', ['package' => $pk->spa_package_id])])
            @endforeach
        </div>

        <div class="card table-wrap" style="margin-top:30px">
            <div class="card-head"><h3>Add-on services</h3><span class="small muted">Optional, on top of any package</span></div>
            <table>
                <thead><tr><th>Service</th><th>What it is</th><th>Time</th><th>Price</th></tr></thead>
                <tbody>
                @forelse ($addons as $s)
                    <tr><td><b>{{ $s->name }}</b></td><td class="small">{{ $s->description }}</td><td>{{ $s->duration_minutes }} min</td><td><b>+{{ ks($s->price) }}</b></td></tr>
                @empty
                    <tr><td colspan="4" class="muted">No add-on services right now.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- v6: how to book, in 3 steps --}}
        <div class="howbook">
            <div class="howbook-head">
                <span class="eyebrow">How to book</span>
                <h2>Three easy <em>steps</em></h2>
            </div>
            <ol class="howbook-steps">
                <li class="howbook-step">
                    <span class="howbook-ic" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 64 64" fill="currentColor"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg><i>1</i></span>
                    <b>Choose</b>
                    <p>Pick your pet, a package and any add-ons you like.</p>
                </li>
                <li class="howbook-step">
                    <span class="howbook-ic" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="18" height="16" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/><path d="M12 13v3l2 1.2"/></svg><i>2</i></span>
                    <b>Book a time</b>
                    <p>Only free times are shown. Pay a 30% deposit by QR or card.</p>
                </li>
                <li class="howbook-step">
                    <span class="howbook-ic" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2.5a2.5 2.5 0 0 0 0 5V16a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2.5a2.5 2.5 0 0 0 0-5Z"/><path d="M14 4v14" stroke-dasharray="2 2.5"/></svg><i>3</i></span>
                    <b>Show your token</b>
                    <p>We confirm your booking and send a token to show when you arrive.</p>
                </li>
            </ol>
            <div class="center"><a class="btn btn-primary" href="{{ route('spa.pet') }}">Book a spa day <span class="arrow" aria-hidden="true"></span></a></div>
        </div>
    </div>
</section>
@endsection
