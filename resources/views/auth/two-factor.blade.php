@extends('layouts.auth')
@section('title', 'Sign-in code')

{{-- v3 two-step sign-in (2FA) for admins: the 6-digit code from the e-mail --}}
@section('content')
<h1 class="au-h">Check your <em>e-mail</em></h1>
<p class="au-lead">We sent a 6-digit sign-in code to <b>{{ $email }}</b>. It works once, for {{ config('shop.security.two_factor_minutes') }} minutes.</p>

<form method="POST" action="{{ route('two-factor.verify') }}" class="au-form" style="margin-top:18px">
    @csrf
    <div class="field">
        <label for="code">Sign-in code</label>
        <input id="code" class="tf-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7"
               pattern="[0-9 ]*" placeholder="000000" required autofocus value="">
        @error('code')<div class="error">{{ $message }}</div>@enderror
    </div>
    <label class="check" style="margin:4px 0 16px">
        <input type="checkbox" name="remember_device" value="1">
        <span>Remember this device for {{ config('shop.security.two_factor_remember_days') }} days</span>
    </label>
    <button class="btn btn-primary btn-block au-submit" type="submit">Verify and sign in <span class="arrow" aria-hidden="true"></span></button>
</form>

<div class="tf-more">
    <form method="POST" action="{{ route('two-factor.resend') }}">
        @csrf
        <button class="tf-link" type="submit">Send a new code</button>
    </form>
    <form method="POST" action="{{ route('two-factor.cancel') }}">
        @csrf
        <button class="tf-link" type="submit">Back to sign in</button>
    </form>
</div>
<p class="xs muted" style="margin-top:14px">No e-mail? Look in the Spam folder. Only tick “Remember this device” on your own phone or computer.</p>
@endsection
