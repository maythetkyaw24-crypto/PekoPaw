<form method="POST" action="{{ route('admin.bookings.check-token') }}" class="tk-check" role="search" aria-label="Check in with booking token">
    @csrf
    <label for="token" class="sr-only">Booking token</label>
    <svg class="tk-icon" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a3 3 0 0 0 0 6v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a3 3 0 0 0 0-6z"/><path d="M13 5v2M13 11v2M13 17v2"/></svg>
    <input id="token" name="token" value="{{ old('token') }}" placeholder="PP-XXXXXX" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="64" required>
    <button class="tk-btn" type="submit">Check in</button>
</form>
