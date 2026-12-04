@extends('layouts.app')
@section('title', $pet->exists ? 'Edit '.$pet->name : 'Add a pet')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Profile', route('profile')], [$pet->exists ? 'Edit pet' : 'Add a pet']],
        'title' => $pet->exists ? 'Edit <em>'.e($pet->name).'</em>' : 'Add a <em>pet</em>',
        'sub' => 'We welcome cats and dogs. These details help our groomers and caretakers.',
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="narrow">
        <form method="POST" action="{{ $pet->exists ? route('pets.update', $pet) : route('pets.store') }}" class="card">
            @csrf
            @if ($pet->exists) @method('PUT') @endif
            <input type="hidden" name="back" value="{{ $back }}">

            <span class="label">Animal</span>
            <div class="grid g2" style="gap:12px;margin-bottom:18px">
                @foreach ($animals as $a)
                    <label class="choice">
                        <input type="radio" name="animal_category_id" value="{{ $a->animal_category_id }}" @checked((int) old('animal_category_id', $pet->animal_category_id ?? $animals->first()->animal_category_id) === (int) $a->animal_category_id) required>
                        <span class="tick" aria-hidden="true"></span>
                        <span class="row" style="flex-wrap:nowrap"><span class="pet-avatar {{ $a->name === 'Cat' ? 'cat' : '' }}" aria-hidden="true">@include('partials.pet-icon', ['cat' => $a->name === 'Cat'])</span><h4>{{ $a->name }}</h4></span>
                    </label>
                @endforeach
            </div>

            <div class="form-grid">
                <div class="field"><label for="name">Pet name</label><input id="name" name="name" value="{{ old('name', $pet->name) }}" required>@error('name')<div class="error">{{ $message }}</div>@enderror</div>
                {{-- v3: breed = the 5 most popular breeds for the chosen animal, or "Other" to type it --}}
                @php
                    $animalNames = $animals->pluck('name', 'animal_category_id');
                    $curAnimal = $animalNames[(int) old('animal_category_id', $pet->animal_category_id ?? $animals->first()->animal_category_id)] ?? null;
                    $curBreed = (string) old('breed_other', $pet->breed);
                    $choice = old('breed_choice', $curBreed === '' ? '' : (in_array($curBreed, \App\Models\Pet::popularBreeds($curAnimal), true) ? $curBreed : '__other'));
                @endphp
                <div class="field breed-field" data-breed-picker>
                    <label for="breed_choice">Breed</label>
                    <select id="breed_choice" name="breed_choice" aria-describedby="breed-hint">
                        <option value="" @selected($choice === '')>Choose a breed…</option>
                        @foreach ($animals as $a)
                            @if (\App\Models\Pet::popularBreeds($a->name))
                                <optgroup label="Popular {{ strtolower($a->name) }} breeds" data-animal="{{ $a->animal_category_id }}">
                                    @foreach (\App\Models\Pet::popularBreeds($a->name) as $b)
                                        <option value="{{ $b }}" @selected($choice === $b && $curAnimal === $a->name)>{{ $b }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                        <option value="__other" @selected($choice === '__other')>Other – I'll type it</option>
                    </select>
                    <input id="breed_other" name="breed_other" value="{{ $choice === '__other' ? $curBreed : '' }}" maxlength="100"
                           placeholder="Type your pet's breed, e.g. Mixed / Chihuahua" aria-label="Type the breed" @if ($choice !== '__other') hidden @endif>
                    <small class="pf-hint" id="breed-hint">Not in the list? Choose “Other” and type it.</small>
                    @error('breed_choice')<div class="error">{{ $message }}</div>@enderror
                    @error('breed_other')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field"><label for="gender">Gender</label>
                    <select id="gender" name="gender">@foreach (\App\Models\Pet::GENDERS as $g)<option value="{{ $g }}" @selected(old('gender', $pet->gender) === $g)>{{ label($g) }}</option>@endforeach</select></div>
            </div>
            {{-- v2.3: age as years + months (no date picker) --}}
            @php [$ageY, $ageM] = $pet->ageParts() ?? [null, null]; @endphp
            <fieldset class="pf-group">
                <legend class="label">Age <span class="pf-opt">– roughly is fine</span></legend>
                <div class="pf-age">
                    <div class="pf-num">
                        <button type="button" class="pf-step" data-step="-1" data-for="age_years" aria-label="One year less">−</button>
                        <input id="age_years" name="age_years" type="number" inputmode="numeric" min="0" max="30" value="{{ old('age_years', $ageY) }}" placeholder="0" aria-describedby="age-hint">
                        <button type="button" class="pf-step" data-step="1" data-for="age_years" aria-label="One year more">+</button>
                        <label for="age_years" class="pf-unit">years</label>
                    </div>
                    <div class="pf-num">
                        <button type="button" class="pf-step" data-step="-1" data-for="age_months" aria-label="One month less">−</button>
                        <input id="age_months" name="age_months" type="number" inputmode="numeric" min="0" max="11" value="{{ old('age_months', $ageM) }}" placeholder="0" aria-describedby="age-hint">
                        <button type="button" class="pf-step" data-step="1" data-for="age_months" aria-label="One month more">+</button>
                        <label for="age_months" class="pf-unit">months</label>
                    </div>
                </div>
                <small class="pf-hint" id="age-hint">e.g. 2 years 6 months, or 0 years 4 months for a puppy / kitten. Leave empty if you don't know.</small>
                @error('age_years')<div class="error">{{ $message }}</div>@enderror
                @error('age_months')<div class="error">{{ $message }}</div>@enderror
            </fieldset>

            {{-- v2.3: size instead of weight --}}
            @php $size = old('size', $pet->sizeKey()); @endphp
            <fieldset class="pf-group">
                <legend class="label">Size</legend>
                <div class="pf-sizes">
                    @foreach (\App\Models\Pet::SIZES as $key => [$sName, $guide])
                        <label class="choice pf-size">
                            <input type="radio" name="size" value="{{ $key }}" @checked($size === $key) required>
                            <span class="tick" aria-hidden="true"></span>
                            <span class="pf-size-ic pf-size-{{ $key }}" aria-hidden="true">
                                <svg viewBox="0 0 64 64"><ellipse cx="32" cy="42" rx="14" ry="12"/><ellipse cx="14" cy="26" rx="6" ry="8"/><ellipse cx="26" cy="15" rx="6" ry="8"/><ellipse cx="38" cy="15" rx="6" ry="8"/><ellipse cx="50" cy="26" rx="6" ry="8"/></svg>
                            </span>
                            <h4>{{ $sName }}</h4>
                            <span class="pf-guide">{{ $guide }}</span>
                        </label>
                    @endforeach
                </div>
                @error('size')<div class="error">{{ $message }}</div>@enderror
            </fieldset>

            <div class="field"><label for="medical_notes">Medical notes, allergies &amp; habits</label>
                <textarea id="medical_notes" name="medical_notes" placeholder="Vaccinations, allergies, medicine, favourite treats…">{{ old('medical_notes', $pet->medical_notes) }}</textarea></div>

            <div class="row between">
                @if ($pet->exists)
                    <button class="link link-danger" type="submit" form="delete-pet">Remove pet</button>
                @else <span></span> @endif
                <div class="row">
                    <a class="btn btn-ghost" href="{{ $back }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">{{ $pet->exists ? 'Save changes' : 'Add pet' }}</button>
                </div>
            </div>
        </form>
        @if ($pet->exists)
            <form id="delete-pet" method="POST" action="{{ route('pets.destroy', $pet) }}" data-confirm="Remove {{ $pet->name }}?">@csrf @method('DELETE')</form>
        @endif
    </div>
</section>
<script>
// v3 breed picker: show only the chosen animal's popular breeds; "Other" opens a text box.
(function () {
    var box = document.querySelector('[data-breed-picker]');
    if (!box) return;
    var sel = box.querySelector('select'), other = box.querySelector('#breed_other');
    var radios = document.querySelectorAll('input[name="animal_category_id"]');
    function animal() { var r = document.querySelector('input[name="animal_category_id"]:checked'); return r ? r.value : ''; }
    function filter() {
        var a = animal();
        sel.querySelectorAll('optgroup').forEach(function (g) {
            var on = g.dataset.animal === a;
            g.hidden = !on; g.disabled = !on;
        });
        var opt = sel.options[sel.selectedIndex];
        if (opt && opt.parentNode.tagName === 'OPTGROUP' && opt.parentNode.disabled) sel.value = '';
    }
    function toggle() {
        var isOther = sel.value === '__other';
        other.hidden = !isOther; other.required = isOther;
        if (isOther && document.activeElement === sel) other.focus();
    }
    radios.forEach(function (r) { r.addEventListener('change', function () { filter(); toggle(); }); });
    sel.addEventListener('change', toggle);
    filter(); toggle();
})();
</script>
@endsection
