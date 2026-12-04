@extends('layouts.app')
@section('title', $product->name)
@section('og_image', $product->imageSrc())   {{-- v6: sharing a product shows its photo --}}

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Shop', route('shop.index')], [$product->category->name, route('shop.index', ['category' => $product->category->slug])], [$product->name]],
        'title' => 'Product <em>details</em>',
    ])
@endsection

@section('content')
@php $stock = $product->inventory->stock_quantity ?? 0; @endphp
<section class="section" style="padding-top:10px">
    <div class="container grid g2" style="align-items:start;gap:40px">
        <div>
            <div class="img-ph" style="aspect-ratio:1;border:8px solid #fff;box-shadow:var(--shadow)">
                @if ($product->image_url)<img src="{{ $product->imageSrc() }}" alt="{{ $product->name }}" data-fly-img>@else @include('partials.paw', ['size' => 120, 'color' => '#648125']) @endif
            </div>
        </div>
        <div class="stack" style="gap:14px">
            <span class="eyebrow">{{ $product->category->name }}</span>
            <h1 style="font-size:40px;margin:0">{{ $product->name }}</h1>
            <p class="small muted" style="margin:0">SKU {{ $product->sku }} ·
                <span class="stock {{ $stock <= 5 ? 'low' : '' }}">{{ $stock > 0 ? ($stock <= 5 ? "Only $stock left" : "In stock ($stock available)") : 'Out of stock' }}</span>
                @if ($product->reviews->count()) · {{ round($product->reviews->avg('rating'), 1) }} rating @endif</p>
            <div style="font:800 32px var(--sans);letter-spacing:-.02em;color:var(--orange-text)">{{ ks($product->price) }}</div>
            <p style="margin:0">{{ $product->description }}</p>

            @if ($stock > 0)
                <form method="POST" action="{{ route('cart.store') }}" class="stack" style="gap:14px" data-cart-add data-price="{{ (float) $product->price }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                    <div>
                        <label for="quantity">Quantity</label>
                        <div class="row">
                            <div class="qty">
                                <button type="button" data-qty="-1" aria-label="Decrease quantity">−</button>
                                <input id="quantity" type="number" name="quantity" value="1" min="1" max="{{ min(99, $stock) }}" inputmode="numeric">
                                <button type="button" data-qty="1" aria-label="Increase quantity">+</button>
                            </div>
                            <span class="small muted">Subtotal <b style="color:var(--text)" data-subtotal>{{ ks($product->price) }}</b></span>
                        </div>
                    </div>
                    <div class="row">
                        <button class="btn btn-primary" type="submit" name="action" value="cart">Add to cart <span class="arrow" aria-hidden="true"></span></button>
                        <button class="btn btn-ghost" type="submit" name="action" value="buy" data-no-ajax>Buy now</button>
                    </div>
                </form>
            @else
                <div class="alert alert-error">Out of stock – please check back soon.</div>
            @endif

            <div class="spec">
                <div>Delivery</div><div>Yangon townships · 1–3 days · {{ ks(config('shop.delivery_fee')) }}</div>
                <div>Payment</div><div>KBZPay · AYA Pay · Visa (paid in full when ordering)</div>
                <div>Suitable for</div><div>{{ $product->animalCategory ? \Illuminate\Support\Str::plural($product->animalCategory->name) : 'Cats & dogs' }}</div>
                <div>Usage guide</div><div>Follow the guide on the pack. Ask our team if you are unsure.</div>
            </div>
        </div>
    </div>

    <div class="container grid g2" style="margin-top:50px;align-items:start">
        <div class="card">
            <h3>Reviews</h3>
            @forelse ($product->reviews as $review)
                <div style="padding:12px 0;border-top:1px solid var(--line)">
                    <div class="row between"><b style="color:var(--text)">{{ $review->user->name }}</b>
                        <span role="img" aria-label="{{ $review->rating }} out of 5 stars" style="color:#5F7A23">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></div>
                    <p class="small" style="margin:6px 0 0">{{ $review->comment }}</p>
                </div>
            @empty
                <p class="small muted" style="margin:0">No reviews yet.</p>
            @endforelse
        </div>
        @if ($reviewItem)
            <form method="POST" action="{{ route('reviews.store') }}" class="card">
                @csrf
                <h3>Review your purchase</h3>
                <input type="hidden" name="order_item_id" value="{{ $reviewItem->order_item_id }}">
                <div class="field"><label for="rating">Rating</label>
                    <select id="rating" name="rating">@for ($r = 5; $r >= 1; $r--)<option value="{{ $r }}">{{ $r }} star{{ $r > 1 ? 's' : '' }}</option>@endfor</select></div>
                <div class="field"><label for="comment">Comment</label><textarea id="comment" name="comment" maxlength="1000"></textarea></div>
                <button class="btn btn-primary" type="submit">Post review</button>
            </form>
        @endif
    </div>

    @if ($related->isNotEmpty())
        <div class="container" style="margin-top:60px">
            <div class="sec-head"><div><span class="eyebrow">More from {{ $product->category->name }}</span><h2>You may also <em>like</em></h2></div>
                <a class="link" href="{{ route('shop.index', ['category' => $product->category->slug]) }}">View all →</a></div>
            <div class="product-grid">@foreach ($related as $p)@include('partials.product-card', ['product' => $p])@endforeach</div>
        </div>
    @endif
</section>
@endsection
