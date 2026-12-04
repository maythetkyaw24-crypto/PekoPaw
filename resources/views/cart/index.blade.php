@extends('layouts.app')
@section('title', 'Your cart')

@php $count = $lines->sum('quantity'); @endphp

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [[auth()->check() ? 'Dashboard' : 'Home', auth()->check() ? route('dashboard') : route('home')], ['Shop', route('shop.index')], ['Cart']],
        'title' => 'Your <em>cart</em>',
        'sub' => $count ? $count.' '.\Illuminate\Support\Str::plural('item', $count).' in your cart. Check out whenever you are ready.' : 'Your cart is waiting for something good.',
        ] + \App\Support\Wizard::shop(1) + [
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="container" data-live="cart">
        @if ($lines->isEmpty())
            <div class="card center" style="padding:50px">
                <h3>Your cart is empty</h3>
                <p class="small">Find food, toys and grooming supplies for your pet.</p>
                <a class="btn btn-primary" href="{{ route('shop.index') }}">Explore the shop <span class="arrow" aria-hidden="true"></span></a>
            </div>
        @else
            <div class="layout-side" data-cart-page data-fee="{{ $deliveryFee }}">
                <div class="card">
                    <div class="card-head"><h3>Products <span class="small muted" style="font-family:var(--sans)" data-cart-lines>· {{ $lines->count() }} {{ \Illuminate\Support\Str::plural('product', $lines->count()) }}</span></h3>
                        <a class="link" href="{{ route('shop.index') }}">‹ Continue shopping</a></div>
                    @foreach ($lines as $line)
                        @php $p = $line->product; $stock = (int) ($p->inventory->stock_quantity ?? 0); @endphp
                        <div class="line-item" data-cart-line="{{ $p->product_id }}" data-price="{{ (float) $p->price }}">
                            <a class="img-ph" href="{{ route('shop.show', $p) }}" aria-label="{{ $p->name }}">
                                @if ($p->image_url)<img src="{{ $p->imageSrc() }}" alt="">@else @include('partials.paw', ['size' => 26, 'color' => '#648125']) @endif
                            </a>
                            <div style="flex:1;min-width:160px">
                                <span class="xs" style="color:var(--orange-text);font-weight:600;letter-spacing:1px;text-transform:uppercase">{{ $p->category?->name }}</span><br>
                                <a href="{{ route('shop.show', $p) }}" style="font:600 15.5px var(--sans);color:var(--text);text-decoration:none">{{ $p->name }}</a><br>
                                <span class="xs muted">{{ ks($p->price) }} each</span>
                                <span class="stock {{ $stock <= 5 ? 'low' : '' }}" style="margin-left:6px">{{ $stock <= 5 ? "Only $stock left" : 'In stock' }}</span>
                                <span class="xs line-error" data-line-error role="alert" hidden></span>
                            </div>
                            <form method="POST" action="{{ route('cart.update', $p) }}" data-cart-qty>
                                @csrf @method('PATCH')
                                <div class="qty">
                                    <button type="button" data-qty="-1" aria-label="Decrease quantity of {{ $p->name }}">−</button>
                                    <label for="q{{ $p->product_id }}" class="sr-only">Quantity of {{ $p->name }}</label>
                                    <input id="q{{ $p->product_id }}" type="number" name="quantity" value="{{ $line->quantity }}" min="1" max="{{ max(1, $stock) }}" data-last="{{ $line->quantity }}">
                                    <button type="button" data-qty="1" aria-label="Increase quantity of {{ $p->name }}">+</button>
                                </div>
                                <noscript><button class="btn btn-ghost btn-sm" type="submit">Update</button></noscript>
                            </form>
                            <b style="min-width:110px;text-align:right;color:var(--text);font-size:16px" data-line-total>{{ ks($line->line_total) }}</b>
                            {{-- Remove product from cart? --}}
                            <form method="POST" action="{{ route('cart.destroy', $p) }}" data-cart-remove>{{-- v6: no confirm pop-up; "Undo" in the toast instead --}}
                                @csrf @method('DELETE')
                                <button class="icon-btn" type="submit" aria-label="Remove {{ $p->name }}">✕</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <aside class="card sticky" aria-live="polite">
                    <h3>Order summary</h3>
                    <div class="sum-row"><span data-sum-label>Subtotal ({{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }})</span><b data-sum-subtotal>{{ ks($subtotal) }}</b></div>
                    <div class="sum-row"><span>Delivery fee</span><b data-sum-fee>{{ ks($deliveryFee) }}</b></div>
                    <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b data-sum-total>{{ ks($subtotal + $deliveryFee) }}</b></div>
                    <a class="btn btn-primary btn-block" href="{{ route('checkout.invoice') }}" data-checkout>Check out <span class="arrow" aria-hidden="true"></span></a>
                    @guest
                        <p class="xs muted center" style="margin:12px 0 0">You will sign in or create a free account at checkout – your cart stays as it is.</p>
                    @else
                        <p class="xs muted center" style="margin:12px 0 0">Pay with <b>KBZPay</b>, <b>WavePay</b>, <b>AYA Pay</b>, bank transfer or <b>Visa</b>. Items are paid in full when you order.</p>
                    @endguest
                </aside>
            </div>
        @endif

        @if ($suggested->isNotEmpty())
            <div class="card-head" style="margin:44px 0 14px"><h3>You may also like</h3></div>
            <div class="product-grid">
                @foreach ($suggested as $product) @include('partials.product-card', ['product' => $product]) @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
