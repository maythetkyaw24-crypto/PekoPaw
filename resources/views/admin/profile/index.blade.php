@extends('layouts.admin')
@section('title', 'My profile')

@section('content')
@php
    $avatar = $user->avatarUrl();
    $tabs = ['details' => 'Profile information', 'security' => 'Security & password'];
@endphp

<div class="ap-head">
    <div>
        <h1>My profile</h1>
        <p>Manage your account details and password.</p>
    </div>
    <a class="btn btn-light" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
</div>

<div class="ap-layout">
    <aside class="ap-side">
        <section class="ap-card ap-overview">
            <div class="ap-avatar ap-avatar-lg">
                @if ($avatar)<img src="{{ $avatar }}" alt="">@else<span>{{ $user->initial() }}</span>@endif
            </div>
            <h2>{{ $user->name }}</h2>
            <div class="ap-badges">
                <span class="ap-role">{{ $user->isAdmin() ? 'Administrator' : label($user->role) }}</span>
                <span class="ap-status {{ $user->is_active ? 'is-on' : 'is-off' }}"><i></i>{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
            </div>
            <dl class="ap-facts">
                <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $user->phone ?: 'Not added' }}</dd></div>
                <div><dt>Last sign-in</dt><dd>{{ $user->last_login_at ? $user->last_login_at->format('j M Y, g:i A') : 'Not recorded yet' }}</dd></div>
                <div><dt>Member since</dt><dd>{{ $user->created_at?->format('j M Y') ?? '—' }}</dd></div>
            </dl>
        </section>

        <nav class="ap-card ap-nav" role="tablist" aria-label="Profile sections">
            @foreach ($tabs as $key => $text)
                <a href="{{ route('admin.profile', ['tab' => $key]) }}" role="tab" id="tab-{{ $key }}" aria-controls="{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" class="{{ $tab === $key ? 'active' : '' }}" data-ap-tab="{{ $key }}">
                    @if ($key === 'details')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    @else
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    @endif
                    {{ $text }}
                </a>
            @endforeach
        </nav>
    </aside>

    <div class="ap-main">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="ap-card ap-panel" id="details" role="tabpanel" aria-labelledby="tab-details" data-ap-form data-ap-panel="details" @if ($tab !== 'details') hidden @endif>
            @csrf @method('PUT')
            <div class="ap-card-head">
                <div><h2>Profile information</h2><p>This name and photo appear in the admin header.</p></div>
            </div>

            <div class="ap-photo">
                <div class="ap-avatar ap-avatar-md" data-avatar-box>
                    <img @if ($avatar) src="{{ $avatar }}" @else hidden @endif alt="" data-avatar-img>
                    <span data-avatar-initial @if ($avatar) hidden @endif>{{ $user->initial() }}</span>
                </div>
                <div class="ap-photo-actions">
                    <label class="btn btn-light btn-sm" for="avatar">{{ $avatar ? 'Change photo' : 'Upload photo' }}</label>
                    <input id="avatar" type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="sr-only" data-avatar-input>
                    @if ($avatar)
                        <label class="ap-check"><input type="checkbox" name="remove_avatar" value="1" data-avatar-remove> Remove photo</label>
                    @endif
                    <small data-avatar-hint>JPG, PNG or WEBP · max 2 MB · at least 64 × 64 px</small>
                    @error('avatar')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="ap-grid">
                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name">
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required autocomplete="email">
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="phone">Phone number <span class="ap-optional">optional</span></label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="numeric" maxlength="14" placeholder="09123456789" autocomplete="tel">
                    @error('phone')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <input id="role" value="{{ $user->isAdmin() ? 'Administrator' : label($user->role) }}" disabled>
                </div>
            </div>

            <div class="ap-actions">
                <button type="reset" class="btn btn-light" data-no-busy>Cancel</button>
                <button type="submit" class="btn btn-coral">Save changes</button>
            </div>
        </form>

        <section class="ap-card ap-panel" id="security" role="tabpanel" aria-labelledby="tab-security" data-ap-panel="security" @if ($tab !== 'security') hidden @endif>
            <div class="ap-card-head">
                <div><h2>Security &amp; password</h2><p>Use a strong password you don't use anywhere else.</p></div>
            </div>

            <div class="ap-sessions">
                <div class="ap-session">
                    <span class="ap-session-ic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></span>
                    <div><b>This device <span class="ap-now">Current session</span></b><small>{{ $device }} · IP {{ $ip }}</small></div>
                </div>
                <div class="ap-session">
                    <span class="ap-session-ic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <div><b>Previous sign-in</b><small>{{ $user->previous_login_at ? $user->previous_login_at->format('j M Y, g:i A').($user->previous_login_ip ? ' · IP '.$user->previous_login_ip : '') : 'No earlier sign-in recorded' }}</small></div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}" class="ap-password" data-ap-form>
                @csrf @method('PUT')
                @include('partials.password-input', ['id' => 'current_password', 'label' => 'Current password', 'autocomplete' => 'current-password'])
                <div class="ap-grid">
                    @include('partials.password-input', ['id' => 'password', 'label' => 'New password', 'autocomplete' => 'new-password', 'meter' => true])
                    @include('partials.password-input', ['id' => 'password_confirmation', 'label' => 'Confirm new password', 'autocomplete' => 'new-password', 'confirms' => 'password'])
                </div>
                <div class="ap-actions">
                    <button type="reset" class="btn btn-light" data-no-busy>Cancel</button>
                    <button type="submit" class="btn btn-coral">Update password</button>
                </div>
            </form>
        </section>
    </div>
</div>

<script src="{{ asset('js/forms.js') }}?v={{ @filemtime(public_path('js/forms.js')) }}"></script>
<script>
(function () {
    var tabs = document.querySelectorAll('[data-ap-tab]');
    var panels = document.querySelectorAll('[data-ap-panel]');
    function show(key) {
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-ap-tab') === key;
            t.classList.toggle('active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (p) { p.hidden = p.getAttribute('data-ap-panel') !== key; });
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            var key = t.getAttribute('data-ap-tab');
            show(key);
            if (window.history && history.replaceState) history.replaceState(null, '', t.href);
        });
    });
})();

(function () {
    var input = document.querySelector('[data-avatar-input]');
    var img = document.querySelector('[data-avatar-img]');
    var initial = document.querySelector('[data-avatar-initial]');
    var hint = document.querySelector('[data-avatar-hint]');
    var remove = document.querySelector('[data-avatar-remove]');
    var original = { src: img.getAttribute('src'), hasImg: !img.hidden, hint: hint.textContent };
    var types = ['image/jpeg', 'image/png', 'image/webp'];

    function restore() {
        if (original.hasImg) { img.src = original.src; img.hidden = false; initial.hidden = true; }
        else { img.removeAttribute('src'); img.hidden = true; initial.hidden = false; }
        hint.textContent = original.hint; hint.classList.remove('is-error');
    }

    input.addEventListener('change', function () {
        var f = input.files[0];
        if (!f) { restore(); return; }
        if (types.indexOf(f.type) === -1 || f.size > 2 * 1024 * 1024) {
            input.value = '';
            restore();
            hint.textContent = types.indexOf(f.type) === -1 ? 'Please choose a JPG, PNG or WEBP image.' : 'This photo is larger than 2 MB.';
            hint.classList.add('is-error');
            return;
        }
        img.src = URL.createObjectURL(f); img.hidden = false; initial.hidden = true;
        hint.textContent = f.name; hint.classList.remove('is-error');
        if (remove) remove.checked = false;
    });

    if (remove) remove.addEventListener('change', function () {
        if (remove.checked) { input.value = ''; img.hidden = true; initial.hidden = false; }
        else restore();
    });

    document.querySelectorAll('[data-ap-form]').forEach(function (form) {
        form.addEventListener('reset', function () {
            if (form.contains(input)) setTimeout(restore, 0);
        });
    });
})();
</script>
@endsection
