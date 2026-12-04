@extends('layouts.app')
@section('title', 'Shop')

{{-- v3 shop: compact heading, filters in one bar above the products, a fixed 4/3/2-column grid
     (one product stays card-sized instead of stretching across the row). --}}
@section('hero')
<section class="shop-head">
    <div class="container shop-head-row">
        <div>
            <nav class="crumbs" aria-label="Breadcrumb">
                @auth<a href="{{ route('dashboard') }}">Dashboard</a>@else<a href="{{ route('home') }}">Home</a>@endauth
                <span aria-hidden="true">/</span>Shop
            </nav>
            <h1>Shop</h1>
            <p>{{ $totalAvailable }} products · food, toys, grooming and accessories, delivered to your door</p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('cart.index') }}">View cart <span class="arrow" aria-hidden="true"></span></a>
    </div>
</section>
@endsection

@section('content')
@php $active = collect(['q', 'pet', 'min', 'max'])->filter(fn ($k) => filled(request($k)))->isNotEmpty() || filled(request('category')); @endphp
<section class="section shop-page">
    <div class="container">
        <div class="shop-bar">
            <nav class="shop-cats" aria-label="Categories">
                <a href="{{ route('shop.index', request()->except('category', 'page')) }}" class="{{ request('category') ? '' : 'active' }}">All</a>
                @foreach ($categories as $c)
                    <a href="{{ route('shop.index', ['category' => $c->slug] + request()->except('category', 'page')) }}" class="{{ request('category') === $c->slug ? 'active' : '' }}">{{ $c->name }} <small>{{ $c->products_count }}</small></a>
                @endforeach
            </nav>

            <form method="GET" class="shop-filters" aria-label="Filters" data-shop-filters>
                @if (request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                <div class="shop-search">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <label for="q" class="sr-only">Search products</label>
                    <input id="q" name="q" value="{{ request('q') }}" placeholder="Search products…">
                </div>
                <div>
                    <label for="pet" class="sr-only">Pet type</label>
                    <select id="pet" name="pet" data-auto-submit>
                        <option value="">All pets</option>
                        @foreach ($animals as $a)
                            <option value="{{ $a->name }}" @selected(request('pet') === $a->name)>{{ \Illuminate\Support\Str::plural($a->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="shop-price">
                    <label for="min" class="sr-only">Minimum price (Ks)</label><input id="min" type="number" name="min" min="0" step="500" value="{{ request('min') }}" placeholder="Min Ks">
                    <span aria-hidden="true">–</span>
                    <label for="max" class="sr-only">Maximum price (Ks)</label><input id="max" type="number" name="max" min="0" step="500" value="{{ request('max') }}" placeholder="Max Ks">
                </div>
                <div>
                    <label for="sort" class="sr-only">Sort</label>
                    <select id="sort" name="sort" data-auto-submit>
                        <option value="newest">Sort: Newest</option>
                        <option value="price_low" @selected(request('sort') === 'price_low')>Price: low to high</option>
                        <option value="price_high" @selected(request('sort') === 'price_high')>Price: high to low</option>
                    </select>
                </div>
                <div class="shop-actions">
                    <button class="btn btn-primary btn-sm" type="submit">Apply</button>
                    @if ($active)<a class="btn btn-ghost btn-sm" href="{{ route('shop.index') }}">Clear</a>@endif
                </div>
            </form>
        </div>

        <div class="shop-meta">
            <span>Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products</span>
            <span class="xs">Only in-stock items are shown</span>
        </div>

        @if ($products->isEmpty())
            <div class="card center shop-empty"><h3>No products found</h3><p class="small">Try another category or <a href="{{ route('shop.index') }}">clear the filters</a>.</p></div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
        <div class="shop-pages">{{ $products->links() }}</div>
    </div>
</section>
<script>
// v3: the pet type and sort lists apply at once; search and price use Apply (or Enter).
document.querySelectorAll('[data-shop-filters] [data-auto-submit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
});
</script>
@endsection
