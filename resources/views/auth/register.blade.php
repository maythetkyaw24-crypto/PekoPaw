@extends('layouts.auth')
@section('title', 'Create account')

@section('content')
<ol class="au-steps" aria-label="Sign-up steps">
    <li class="on" aria-current="step"><span>1</span> Your account</li>
    <li><span>2</span> Your pet</li>
</ol>
<h1 class="au-h">Create your <em>account</em></h1>
<p class="au-lead">One account for shopping, spa days and hotel stays.</p>
@include('auth._continue')

<form method="POST" action="{{ route('register') }}" class="au-form">
    @csrf
    <div class="field">
        <label for="name">Full name</label>
        <div class="au-in">
            <svg class="au-in-ic" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Your name">
        </div>
        @error('name')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="au-grid">
        <div class="field">
            <label for="email">Email</label>
            <div class="au-in">
                <svg class="au-in-ic" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">
            </div>
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="phone">Phone number</label>
            <div class="au-in">
                <svg class="au-in-ic" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/></svg>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="09XXXXXXXXX"
                       inputmode="numeric" maxlength="11" minlength="9" pattern="[0-9]{9,11}" title="9 to 11 digits, numbers only" data-digits aria-describedby="phone-hint">
            </div>
            <small class="au-hint" id="phone-hint">Numbers only, up to 11 digits</small>
            @error('phone')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
    @include('partials.password-input', ['id' => 'password', 'label' => 'Password', 'autocomplete' => 'new-password', 'placeholder' => 'e.g. Peko#2026', 'meter' => true, 'icon' => true])
    @include('partials.password-input', ['id' => 'password_confirmation', 'label' => 'Confirm password', 'autocomplete' => 'new-password', 'placeholder' => 'Type it again', 'confirms' => 'password', 'icon' => true])
    <label class="check au-terms"><input type="checkbox" name="terms" value="1" @checked(old('terms'))> <span>I agree to the terms and the booking &amp; cancellation policy</span></label>
    @error('terms')<div class="error" style="margin-top:-8px;margin-bottom:12px">{{ $message }}</div>@enderror
    <button class="btn btn-primary btn-block au-submit" type="submit">Create account <span class="arrow" aria-hidden="true"></span></button>
</form>
<p class="au-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
