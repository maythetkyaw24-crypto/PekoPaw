@extends('layouts.auth')
@section('title', 'Reset code')

{{-- v3 forgot password: tap the button in the e-mail, or type its 6-digit code here --}}
@section('content')
<h1 class="au-h">Check your <em>e-mail</em></h1>
<p class="au-lead">We sent a message to <b>{{ $email }}</b>. Tap <b>Reset password</b> in it, or type its 6-digit code here. The code works for {{ config('shop.security.reset_code_minutes') }} minutes.</p>

<form method="POST" action="{{ route('password.code.verify') }}" class="au-form" style="margin-top:18px">
    @csrf
    <div class="field">
        <label for="code">Reset code</label>
        <input id="code" class="tf-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7"
               pattern="[0-9 ]*" placeholder="000000" required autofocus value="">
        @error('code')<div class="error">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary btn-block au-submit" type="submit">Continue <span class="arrow" aria-hidden="true"></span></button>
</form>

<div class="tf-more">
    <form method="POST" action="{{ route('password.code.resend') }}">
        @csrf
        <button class="tf-link" type="submit">Send a new code</button>
    </form>
    <a class="tf-link" href="{{ route('password.request') }}">Use another e-mail</a>
</div>
<p class="xs muted" style="margin-top:14px">No e-mail? Look in the Spam folder. Still nothing? Call {{ config('shop.phone') }}.</p>
@endsection
