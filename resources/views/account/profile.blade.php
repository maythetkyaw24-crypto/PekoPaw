@extends('layouts.app')
@section('title', 'Profile management')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Profile']],
        'title' => 'Profile <em>management</em>',
        'sub' => 'View and update your information, pets and delivery addresses.',
    ])
@endsection

@section('content')
@php($initials = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''))
<section class="section" style="padding-top:10px">
    <div class="container profile-layout">
        <nav class="card side-nav sticky" aria-label="Profile sections" style="padding:10px">
            <a href="#account" class="active"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>Account details</a>
            <a href="#pets"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="16" rx="4.5" ry="3.8"/><ellipse cx="5.5" cy="10.5" rx="1.9" ry="2.5"/><ellipse cx="9.5" cy="6.5" rx="1.9" ry="2.5"/><ellipse cx="14.5" cy="6.5" rx="1.9" ry="2.5"/><ellipse cx="18.5" cy="10.5" rx="1.9" ry="2.5"/></svg>My pets</a>
            <a href="#addresses"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>Delivery addresses</a>
            <a href="#password"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1.2"/></svg>Change password</a>
            <a href="{{ route('history') }}"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>Orders &amp; bookings</a>
            <hr style="border:0;border-top:1px solid var(--line);width:100%;margin:6px 0">
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="link link-danger sn-logout" style="margin:8px 14px"><svg class="sn-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/></svg>Log out</button></form>
        </nav>

        <div class="stack" style="gap:22px">
            {{-- Edit? → Enter new user info --}}
            <form id="account" method="POST" action="{{ route('profile.update') }}" class="card">
                @csrf @method('PUT')
                <div class="card-head"><h3>Account details</h3><span class="small muted">View and update your information</span></div>
                <div class="row" style="margin-bottom:18px">
                    <span class="avatar" style="width:64px;height:64px;font-size:22px" aria-hidden="true">{{ $initials }}</span>
                    <span class="small muted">Member since {{ $user->created_at->format('F Y') }}</span>
                </div>
                <div class="form-grid">
                    <div class="field"><label for="name">Full name</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required>@error('name')<div class="error">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="phone">Phone number</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" type="tel" inputmode="numeric" maxlength="11" minlength="9" pattern="[0-9]{9,11}" title="9 to 11 digits, numbers only" data-digits required>@error('phone')<div class="error">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="error">{{ $message }}</div>@enderror</div>
                </div>
                <div class="row" style="justify-content:flex-end">
                    <a class="btn btn-ghost" href="{{ route('profile') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">Save changes</button>
                </div>
            </form>

            {{-- Add new pet? --}}
            <div id="pets" class="card">
                <div class="card-head"><h3>My pets</h3><a class="btn btn-primary btn-sm" href="{{ route('pets.create') }}">+ Add pet</a></div>
                <div class="grid g2" style="gap:12px">
                    @forelse ($pets as $pet)
                        <div class="list-row" style="align-items:flex-start">
                            <span class="pet-avatar {{ $pet->animalCategory->name === 'Cat' ? 'cat' : '' }}" aria-hidden="true">@include('partials.pet-icon', ['cat' => $pet->animalCategory->name === 'Cat'])</span>
                            <div style="flex:1">
                                <b style="font:700 16px var(--sans);color:var(--text)">{{ $pet->name }}</b><br>
                                <span class="xs muted">{{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Mixed' }}<br>
                                    @if ($pet->ageLabel()){{ $pet->ageLabel() }} · @endif @if ($pet->sizeLabel()){{ $pet->sizeLabel() }} · @endif{{ label($pet->gender) }}</span>
                                @if ($pet->medical_notes)<br><span class="xs" style="color:var(--orange-text)">{{ \Illuminate\Support\Str::limit($pet->medical_notes, 60) }}</span>@endif
                            </div>
                            <a class="small" href="{{ route('pets.edit', $pet) }}" style="font-weight:600">Edit</a>
                        </div>
                    @empty
                        <p class="small muted">No pets yet – add your cat or dog to book spa and hotel stays.</p>
                    @endforelse
                </div>
                <p class="xs muted" style="margin:14px 0 0">Pet details (breed, weight, notes) are used for spa and hotel bookings.</p>
            </div>

            <div id="addresses" class="card">
                <div class="card-head"><h3>Delivery addresses</h3><a class="btn btn-primary btn-sm" href="{{ route('addresses.create') }}">+ Add address</a></div>
                <div class="grid g2" style="gap:12px">
                    @forelse ($addresses as $a)
                        <div class="list-row" style="flex-direction:column;align-items:flex-start;gap:4px">
                            <span><b style="color:var(--text)">{{ $a->recipient_name }}</b> @if ($a->is_default)<span class="badge badge-paid">Default</span>@endif</span>
                            <span class="xs muted">{{ $a->phone }}<br>{{ $a->fullAddress() }}</span>
                            <span class="row" style="gap:14px;margin-top:4px">
                                <a class="small" href="{{ route('addresses.edit', $a) }}" style="font-weight:600">Edit</a>
                                @unless ($a->is_default)
                                    <form method="POST" action="{{ route('addresses.default', $a) }}">@csrf @method('PATCH')<button class="link" type="submit" style="border:0">Set as default</button></form>
                                @endunless
                                <form method="POST" action="{{ route('addresses.destroy', $a) }}" data-confirm="Delete this address?">@csrf @method('DELETE')<button class="link link-danger" type="submit" style="border:0">Delete</button></form>
                            </span>
                        </div>
                    @empty
                        <p class="small muted">No saved addresses yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Enter new passwords --}}
            <form id="password" method="POST" action="{{ route('profile.password') }}" class="card">
                @csrf @method('PUT')
                <h3>Change password</h3>
                @if (session('pw_status'))<div class="alert alert-success" role="status">{{ session('pw_status') }}</div>@endif
                @if (session('pw_error'))<div class="alert alert-error" role="alert">{{ session('pw_error') }}</div>@endif
                @include('partials.password-input', ['id' => 'current_password', 'label' => 'Current password', 'autocomplete' => 'current-password'])
                <div class="form-grid">
                    @include('partials.password-input', ['id' => 'new_password', 'name' => 'password', 'label' => 'New password', 'autocomplete' => 'new-password', 'meter' => true])
                    @include('partials.password-input', ['id' => 'password_confirmation', 'label' => 'Confirm new password', 'autocomplete' => 'new-password', 'confirms' => 'new_password'])
                </div>
                <div class="row between" style="align-items:center">
                    {{-- v2.2: forgot the current password → e-mail a one-time reset link to this account's address --}}
                    <span class="small">Forgot your current password?
                        <button class="link" type="submit" form="forgot-password-form">Email me a reset link</button></span>
                    <button class="btn btn-primary" type="submit">Update password</button>
                </div>
                <p class="xs muted" style="margin:8px 0 0">The link goes to {{ auth()->user()->email }}, works once and expires after 60 minutes.</p>
            </form>
            <form id="forgot-password-form" method="POST" action="{{ route('profile.password.forgot') }}" hidden>@csrf</form>
        </div>
    </div>
</section>
@endsection
