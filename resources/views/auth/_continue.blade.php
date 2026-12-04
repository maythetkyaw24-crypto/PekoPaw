{{-- v2.2: a guest was sent here from checkout or a booking – tell them why and that nothing is lost.
     (v2.3 fix: the sentence is built in PHP – "saved@endif" was not compiled by Blade and broke the page layout.) --}}
@php
    $intended = (string) session('url.intended', '');
    $path = parse_url($intended, PHP_URL_PATH) ?: '';
    $cartItems = app(\App\Services\CartService::class)->count();
    $why = match (true) {
        str_starts_with($path, '/checkout') || str_starts_with($path, '/orders') => 'finish your checkout',
        str_starts_with($path, '/spa') || str_starts_with($path, '/hotel') || str_starts_with($path, '/bookings') => 'finish your booking',
        default => null,
    };
    $back = 'You will come straight back here'
        .($cartItems ? ' – your cart ('.$cartItems.' '.\Illuminate\Support\Str::plural('item', $cartItems).') is saved' : '').'.';
@endphp
@if ($why)
    <div class="au-note" role="status">
        <span class="au-note-ic" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
        </span>
        <span><b>Sign in or create a free account to {{ $why }}.</b> {{ $back }}</span>
    </div>
@endif
