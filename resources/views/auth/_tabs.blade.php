{{-- v2.3 – "Sign in | Create account" switch at the top of the auth card. @include('auth._tabs', ['active' => 'login']) --}}
<nav class="au-tabs" aria-label="Account">
    <a href="{{ route('login') }}" class="{{ $active === 'login' ? 'on' : '' }}" @if ($active === 'login') aria-current="page" @endif>Sign in</a>
    <a href="{{ route('register') }}" class="{{ $active === 'register' ? 'on' : '' }}" @if ($active === 'register') aria-current="page" @endif>Create account</a>
</nav>
