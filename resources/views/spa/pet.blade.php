@extends('layouts.app')
@section('title', 'Spa booking – select your pet')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Spa']],
        'eyebrow' => 'Spa booking',
        'title' => 'Which pet is this booking <em>for</em>?',
        'sub' => 'Prices and grooming time depend on your pet’s type and size.',
        ] + \App\Support\Wizard::spa(1, $summary['modifying'] ?? null) + [
    ])
@endsection

@section('content')
@include('spa._modifying')
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('spa.pet.save') }}" class="container layout-side">
        @csrf
        <div class="card">
            <div class="card-head"><h3>Your pets</h3><a class="link" href="{{ route('profile') }}#pets">Manage pets</a></div>
            <div class="grid g2" style="gap:12px">
                @foreach ($pets as $pet)
                    <label class="choice">
                        <input type="radio" name="pet_id" value="{{ $pet->pet_id }}" @checked((int) session('spa.pet_id', $pets->first()?->pet_id) === (int) $pet->pet_id)>
                        <span class="tick" aria-hidden="true"></span>
                        <span class="row" style="flex-wrap:nowrap">
                            <span class="pet-avatar {{ $pet->animalCategory->name === 'Cat' ? 'cat' : '' }}" aria-hidden="true">@include('partials.pet-icon', ['cat' => $pet->animalCategory->name === 'Cat'])</span>
                            <span><h4>{{ $pet->name }}</h4><span class="xs">{{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Mixed' }}@if ($pet->ageLabel()) · {{ $pet->ageLabel() }} @endif @if ($pet->sizeLabel()) · {{ $pet->sizeLabel() }} @endif</span></span>
                        </span>
                    </label>
                @endforeach
                <a class="add-card" href="{{ route('pets.create', ['back' => route('spa.pet')]) }}">+ Add a new pet</a>
            </div>
            @if ($pets->isEmpty())<p class="small muted" style="margin:14px 0 0">Add your cat or dog first – it only takes a minute.</p>@endif
        </div>
        @include('spa._summary', ['summary' => $summary, 'buttonLabel' => 'Continue', 'disabled' => $pets->isEmpty()])
    </form>
</section>
@endsection
