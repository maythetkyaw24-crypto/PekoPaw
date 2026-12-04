@extends('layouts.app')
@section('title', 'Spa booking – packages & services')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Spa', route('spa.pet')], [$summary['pet']->name ?? 'Pet']],
        'eyebrow' => 'Spa booking · '.($summary['pet']->name ?? ''),
        'title' => 'Choose a package or <em>services</em>',
        'sub' => 'Pick one package, then add extra services if you need them.',
        ] + \App\Support\Wizard::spa(2, $summary['modifying'] ?? null) + [
    ])
@endsection

@section('content')
@include('spa._modifying')
@php($chosenAddons = session('spa.addon_ids', []))
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('spa.services.save') }}" class="container layout-side" data-spa-form>
        @csrf
        <div class="stack" style="gap:20px">
            <fieldset class="card" style="margin:0">
                <legend class="sr-only">Packages</legend>
                <div class="card-head"><h3>Packages</h3><span class="small muted">Choose one</span></div>
                <div class="grid g3" style="gap:12px">
                    @foreach ($packages as $i => $pk)
                        @php($lines = array_values(array_filter(array_map('trim', explode("\n", (string) $pk->description)))))
                        <label class="choice">
                            <input type="radio" name="spa_package_id" value="{{ $pk->spa_package_id }}" data-price="{{ (float) $pk->price }}" data-min="{{ $pk->duration_minutes }}" data-name="{{ $pk->name }}"
                                   @checked((int) session('spa.package_id', $packages->get(1)?->spa_package_id ?? $packages->first()?->spa_package_id) === (int) $pk->spa_package_id)>
                            <span class="tick" aria-hidden="true"></span>
                            <span class="xs" style="color:var(--orange-text);font-weight:700;letter-spacing:1.4px;text-transform:uppercase">{{ ['Essential', 'Most popular', 'Luxury'][$i] ?? 'Package' }}</span>
                            <h4>{{ $pk->name }}</h4>
                            <span class="xs muted">{{ $pk->duration_minutes }} min · Dogs &amp; cats</span>
                            <ul>@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ul>
                            <span class="price">{{ ks($pk->price) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="card" style="margin:0">
                <legend class="sr-only">Add more services</legend>
                <div class="card-head"><h3>Add more services?</h3><span class="small muted">Optional add-ons on top of your package</span></div>
                <div class="grid g2" style="gap:12px">
                    @forelse ($addons as $s)
                        <label class="choice" style="padding-left:52px">
                            <input type="checkbox" name="addon_ids[]" value="{{ $s->service_id }}" data-price="{{ (float) $s->price }}" data-min="{{ $s->duration_minutes }}" data-name="{{ $s->name }}" @checked(in_array($s->service_id, $chosenAddons))>
                            <span class="tick" aria-hidden="true" style="left:16px;right:auto;border-radius:7px"></span>
                            <span class="row between" style="flex-wrap:nowrap;align-items:flex-start">
                                <span><b style="color:var(--text)">{{ $s->name }}</b><br><span class="xs muted">{{ $s->description }} · {{ $s->duration_minutes }} min</span></span>
                                <b style="font:800 15px var(--sans);color:var(--orange-text);white-space:nowrap">+{{ ks($s->price) }}</b>
                            </span>
                        </label>
                    @empty
                        <p class="small muted">No add-on services right now.</p>
                    @endforelse
                </div>
            </fieldset>
            <a class="link" href="{{ route('spa.pet') }}" style="align-self:flex-start">‹ Change pet</a>
        </div>

        @include('spa._summary', ['summary' => $summary, 'buttonLabel' => 'Choose date &amp; time', 'disabled' => false])
    </form>
</section>
@endsection
