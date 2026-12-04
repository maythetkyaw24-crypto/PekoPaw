@extends('layouts.auth')
@section('title', 'Choose a new password')

@section('content')
<h1 class="au-h">Choose a new <em>password</em></h1>
<p class="small muted">Use a strong password you don’t use anywhere else.</p>

<form method="POST" action="{{ route('password.update') }}" style="margin-top:22px">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
        @error('email')<div class="error">{{ $message }}</div>@enderror
    </div>
    @include('partials.password-input', ['id' => 'password', 'label' => 'New password', 'autocomplete' => 'new-password', 'meter' => true, 'autofocus' => true])
    @include('partials.password-input', ['id' => 'password_confirmation', 'label' => 'Confirm new password', 'autocomplete' => 'new-password', 'confirms' => 'password'])
    <button class="btn btn-primary btn-block" type="submit">Save new password <span class="arrow" aria-hidden="true"></span></button>
</form>
@auth
    <a class="btn btn-ghost btn-block" href="{{ route('profile') }}" style="margin-top:12px">Back to my profile</a>
@else
    <a class="btn btn-ghost btn-block" href="{{ route('login') }}" style="margin-top:12px">Back to sign in</a>
@endauth
@endsection
