@php $stock = (int) ($product->inventory->stock_quantity ?? 0); @endphp
<article class="product-card">
    <a class="thumb img-ph" href="{{ route('shop.show', $product) }}" aria-label="{{ $product->name }}">
        @if ($product->image_url)
            <img src="{{ $product->imageSrc() }}" alt="" loading="lazy">
        @else
            @include('partials.paw', ['size' => 70, 'color' => '#648125'])
        @endif
        @if ($stock > 0 && $stock <= 5)<span class="tag">Only {{ $stock }} left</span>
        @elseif ($product->created_at && $product->created_at->gt(now()->subDays(14)))<span class="tag">New</span>@endif
    </a>
    <div class="body">
        <span class="brand">{{ $product->category?->name }}</span>
        <a class="name" href="{{ route('shop.show', $product) }}">{{ $product->name }}</a>
        <div class="meta">
            <span>For {{ $product->animalCategory ? \Illuminate\Support\Str::plural($product->animalCategory->name) : 'cats & dogs' }}</span>
            <span class="stock {{ $stock <= 5 ? 'low' : '' }}">{{ $stock < 1 ? 'Out of stock' : ($stock <= 5 ? "Only $stock left" : 'In stock') }}</span>
        </div>
        <div class="row between card-price" style="margin-top:auto;padding-top:8px">
            <span class="price" style="padding:0">{{ ks($product->price) }}</span>
            <span class="xs muted" data-card-subtotal hidden></span>
        </div>
        @if ($stock > 0)
            {{-- v2.2: choose a quantity, add to cart and keep browsing (no checkout redirect) --}}
            <form class="add-row" method="POST" action="{{ route('cart.store') }}" data-cart-add data-price="{{ (float) $product->price }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                <div class="qty qty-sm">
                    <button type="button" data-qty="-1" aria-label="Decrease quantity of {{ $product->name }}">−</button>
                    <label for="pq{{ $product->product_id }}" class="sr-only">Quantity of {{ $product->name }}</label>
                    <input id="pq{{ $product->product_id }}" type="number" name="quantity" value="1" min="1" max="{{ min(99, $stock) }}" inputmode="numeric">
                    <button type="button" data-qty="1" aria-label="Increase quantity of {{ $product->name }}">+</button>
                </div>
                <button class="btn btn-primary btn-sm add-btn" type="submit" aria-label="Add {{ $product->name }} to cart">Add to cart</button>
            </form>
        @else
            <button class="btn btn-ghost btn-sm" type="button" disabled style="margin-top:8px">Out of stock</button>
        @endif
    </div>
</article>
