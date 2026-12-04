@extends('layouts.auth')
@section('title', 'Sign in')

@section('content')
<h1 class="au-h">Welcome <em>Back!</em></h1>
<p class="au-lead">Log in to check on your furry friends 🐾</p>
@include('auth._continue')

@if (session('locked'))
    {{-- v3: 3 wrong passwords → short lock for NEW devices. A device that signed in before can still sign in. --}}
    @php $lk = session('locked'); @endphp
    <div class="lock-box" role="alert">
        <div class="lock-head">
            <span class="lock-ico" aria-hidden="true">🔒</span>
            <div>
                <b>{{ ! empty($lk['admin']) ? 'This admin account is locked on this device' : 'Your account is locked' }}</b>
                <p>After {{ config('shop.security.max_attempts') }} wrong passwords we locked it to keep it safe. Try again in <b>{{ $lk['minutes'] }} min</b>.</p>
            </div>
        </div>
        <ol class="lock-steps">
            <li><b>Use your usual phone or computer.</b> A device you signed in on before can still sign in with the right password.</li>
            <li><b>Forgot your password?</b> Reset it by e-mail – that unlocks the account right away.
                <a class="btn btn-primary btn-sm" href="{{ route('password.request') }}">Reset password</a></li>
            @if (empty($lk['admin']))
                <li><b>Still stuck?</b> Ask our team to unlock it. We call the phone number on your account to check it's you.
                    @if ($lk['requested'])
                        <span class="lock-sent">✓ Request already sent – we'll call you soon.</span>
                    @else
                        <details class="lock-req">
                            <summary>Ask Peko Paw to unlock</summary>
                            <form method="POST" action="{{ route('login.unlock') }}" class="stack" style="gap:8px;margin-top:10px">
                                @csrf
                                <input type="hidden" name="login" value="{{ old('login') }}">
                                <textarea name="note" rows="2" maxlength="500" placeholder="Optional – e.g. best time to call you"></textarea>
                                <button class="btn btn-ghost btn-sm" type="submit">Send unlock request</button>
                            </form>
                        </details>
                    @endif
                </li>
                <li><b>Urgent?</b> Call <a href="tel:{{ preg_replace('/\s+/', '', config('shop.phone')) }}">{{ config('shop.phone') }}</a> · {{ config('shop.hours') }}</li>
            @else
                <li><b>Or just wait</b> {{ $lk['minutes'] }} min – the lock ends by itself.</li>
            @endif
        </ol>
    </div>
@endif
<form method="POST" action="{{ route('login') }}" class="au-form">
    @csrf
    <div class="field">
        <label for="login">Email or phone number</label>
        <div class="au-in">
            <svg class="au-in-ic" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <input id="login" name="login" value="{{ old('login') }}" placeholder="you@example.com or 09XXXXXXXXX" required autofocus autocomplete="username">
        </div>
        @error('login')<div class="error">{{ $message }}</div>@enderror
    </div>
    @include('partials.password-input', ['id' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password', 'icon' => true, 'placeholder' => 'Your password'])
    <div class="au-row">
        <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>
    <button class="btn btn-primary btn-block au-submit" type="submit">Sign in <span class="arrow" aria-hidden="true"></span></button>
</form>

<p class="au-switch">You need an account to add pets, save delivery addresses, place orders and make bookings. <a href="{{ route('register') }}">Create a free account</a></p>
@endsection
