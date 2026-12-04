{{--
  Password field with a show/hide (eye) toggle and, for new passwords, a live strength checklist.
  @include('partials.password-input', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'autocomplete' => 'new-password', 'meter' => true])
  The same rule is enforced on the server (App\Support\Rules::password()). v2.3: 'icon' => true adds a lock icon (auth pages).
--}}
@php
    $meter = $meter ?? false;
    $name = $name ?? $id;
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="pw-wrap{{ ! empty($icon) ? ' au-in' : '' }}">
        @if (! empty($icon))
            <svg class="au-in-ic" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        @endif
        <input id="{{ $id }}" type="password" name="{{ $name }}" required autocomplete="{{ $autocomplete ?? 'current-password' }}"
               placeholder="{{ $placeholder ?? '••••••••' }}" maxlength="72"
               @if ($meter) minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}"
                   title="At least 8 characters with upper and lower case letters, a number and a symbol" data-pw-meter aria-describedby="{{ $id }}-rules" @endif
               @if (! empty($confirms)) data-pw-confirm="{{ $confirms }}" @endif
               @if (! empty($autofocus)) autofocus @endif>
        <button class="pw-toggle" type="button" data-pw-toggle="{{ $id }}" aria-controls="{{ $id }}" aria-label="Show password" aria-pressed="false">
            <svg class="eye-open" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 4.2A9.6 9.6 0 0 1 12 4c6.5 0 10 8 10 8a17 17 0 0 1-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2M2 2l20 20"/></svg>
        </button>
    </div>
    @if ($meter)
        <ul class="pw-rules" id="{{ $id }}-rules" data-pw-rules="{{ $id }}" aria-live="polite">
            <li data-rule="len">8+ characters</li>
            <li data-rule="lower">Lowercase letter</li>
            <li data-rule="upper">Uppercase letter</li>
            <li data-rule="num">Number</li>
            <li data-rule="sym">Symbol (e.g. ! @ # $)</li>
        </ul>
    @endif
    @error($name)<div class="error">{{ $message }}</div>@enderror
</div>
