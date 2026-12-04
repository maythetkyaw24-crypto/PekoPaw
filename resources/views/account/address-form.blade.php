@extends('layouts.app')
@section('title', $address->exists ? 'Edit address' : 'Add an address')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Profile', route('profile')], [$address->exists ? 'Edit address' : 'Add an address']],
        'title' => $address->exists ? 'Edit <em>address</em>' : 'Add an <em>address</em>',
        'sub' => 'Where should we deliver your pet’s food and supplies?',
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="narrow">
        <form method="POST" action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}" class="card">
            @csrf
            @if ($address->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="field"><label for="recipient_name">Recipient name</label><input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name ?? auth()->user()->name) }}" required>@error('recipient_name')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="phone">Phone number</label><input id="phone" name="phone" value="{{ old('phone', $address->phone ?? auth()->user()->phone) }}" type="tel" inputmode="numeric" maxlength="11" minlength="9" pattern="[0-9]{9,11}" title="9 to 11 digits, numbers only" data-digits required>@error('phone')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field"><label for="street_address">Street address</label><input id="street_address" name="street_address" value="{{ old('street_address', $address->street_address) }}" placeholder="No. / street / building" required>@error('street_address')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="form-grid">
                <div class="field"><label for="township">Township</label><input id="township" name="township" value="{{ old('township', $address->township) }}" required></div>
                <div class="field"><label for="city">City</label><input id="city" name="city" value="{{ old('city', $address->city) }}" required></div>
                <div class="field"><label for="postal_code">Postal code (optional)</label><input id="postal_code" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}"></div>
            </div>
            <label class="check field"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default))> Use as my default delivery address</label>
            <div class="row" style="justify-content:flex-end">
                <a class="btn btn-ghost" href="{{ route('profile') }}#addresses">Cancel</a>
                <button class="btn btn-primary" type="submit">Save address</button>
            </div>
        </form>
    </div>
</section>
@endsection
