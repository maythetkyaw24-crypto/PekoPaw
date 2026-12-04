@extends('layouts.auth')
@section('title', 'Forgot password')

@section('content')
<h1 class="au-h">Forgot your <em>password</em>?</h1>
<p class="small muted">Enter the email of your account and we will send you a reset button and a 6-digit code. Use either one to choose a new password.</p>

<form method="POST" action="{{ route('password.email') }}" style="margin-top:22px">
    @csrf
    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com">
        @error('email')<div class="error">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary btn-block" type="submit">Send reset link <span class="arrow" aria-hidden="true"></span></button>
</form>
<p class="xs muted" style="margin-top:14px">Signed up with a phone number only, or no email arriving? Call {{ config('shop.phone') }} or email {{ config('shop.email') }}.</p>
<a class="btn btn-ghost btn-block" href="{{ route('login') }}" style="margin-top:12px">Back to sign in</a>
@endsection
