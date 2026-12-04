@extends('layouts.admin')
@section('title', 'Products')

@section('content')
@php
    $stockFilter = request('stock');
    $base = array_filter(['category' => $category?->product_category_id, 'q' => request('q')]);
@endphp

<div class="px-head">
    <div>
        <h1>Products &amp; stock</h1>
        <p>Manage your shop catalogue and keep stock levels healthy.</p>
    </div>
    <a class="btn btn-coral" href="{{ route('admin.products.create', ['category' => $category?->product_category_id]) }}">+ Add product</a>
</div>

<div class="px-stats">
    <a class="px-stat {{ ! $stockFilter ? 'active' : '' }}" href="{{ route('admin.products.index', $base) }}">
        <span class="px-stat-label">Total products</span>
        <b>{{ number_format($stats['total']) }}</b>
        <small>{{ $stats['active'] }} shown in shop</small>
    </a>
    <a class="px-stat px-stat-warn {{ $stockFilter === 'low' ? 'active' : '' }}" href="{{ route('admin.products.index', $base + ['stock' => 'low']) }}">
        <span class="px-stat-label"><i class="px-dot"></i>Low stock</span>
        <b>{{ $stats['low'] }}</b>
        <small>At or below reorder level</small>
    </a>
    <a class="px-stat px-stat-danger {{ $stockFilter === 'out' ? 'active' : '' }}" href="{{ route('admin.products.index', $base + ['stock' => 'out']) }}">
        <span class="px-stat-label"><i class="px-dot"></i>Out of stock</span>
        <b>{{ $stats['out'] }}</b>
        <small>Customers can't buy these</small>
    </a>
    <div class="px-stat">
        <span class="px-stat-label">Stock value</span>
        <b>{{ ks($stats['value']) }}</b>
        <small>At current selling price</small>
    </div>
</div>

<section class="px-panel">
    <nav class="px-cats" aria-label="Product categories">
        <a class="px-cat {{ $category ? '' : 'active' }}" href="{{ route('admin.products.index', array_filter(['q' => request('q'), 'stock' => $stockFilter])) }}" @unless ($category) aria-current="page" @endunless>
            All <span class="px-cat-count">{{ $categories->sum('products_count') }}</span>
        </a>
        @foreach ($categories as $c)
            @php $isActive = $category?->product_category_id === $c->product_category_id; @endphp
            <a class="px-cat {{ $isActive ? 'active' : '' }}" href="{{ route('admin.products.index', array_filter(['category' => $c->product_category_id, 'q' => request('q'), 'stock' => $stockFilter])) }}" @if ($isActive) aria-current="page" @endif>
                {{ $c->name }} <span class="px-cat-count">{{ $c->products_count }}</span>
                @if ($c->low_count)<i class="px-cat-alert" title="{{ $c->low_count }} low stock"></i>@endif
            </a>
        @endforeach
    </nav>

    <form method="GET" class="px-toolbar" role="search">
        @if ($category)<input type="hidden" name="category" value="{{ $category->product_category_id }}">@endif
        <label class="px-search">
            <span class="sr-only">Search products</span>
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Search by name or SKU">
        </label>
        <label class="sr-only" for="stock">Stock</label>
        <select id="stock" name="stock" class="px-select">
            <option value="">All stock levels</option>
            <option value="low" @selected($stockFilter === 'low')>Low stock</option>
            <option value="out" @selected($stockFilter === 'out')>Out of stock</option>
        </select>
        <button class="btn btn-coral px-btn" type="submit">Search</button>
        @if (request('q') || $stockFilter)
            <a class="px-clear" href="{{ route('admin.products.index', array_filter(['category' => $category?->product_category_id])) }}">Clear</a>
        @endif
    </form>

    <div class="px-table-wrap">
        <table class="px-table">
            <thead>
                <tr><th>Product</th><th>Category</th><th class="px-num">Price</th><th>Stock</th><th>Status</th><th class="px-right">Actions</th></tr>
            </thead>
            <tbody>
            @forelse ($products as $product)
                @php
                    $inv = $product->inventory;
                    $qty = (int) ($inv->stock_quantity ?? 0);
                    $reorder = (int) ($inv->reorder_level ?? 0);
                    $level = $qty <= 0 ? 'out' : ($inv && $inv->isLow() ? 'low' : 'ok');
                    $fill = $qty <= 0 ? 0 : min(100, round($qty / max(1, $reorder * 3) * 100));
                @endphp
                <tr>
                    <td>
                        <div class="px-product">
                            <img src="{{ $product->imageSrc() }}" alt="" loading="lazy">
                            <div>
                                <b>{{ $product->name }}</b>
                                <span class="px-sku">{{ $product->sku }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="px-cat-cell">
                            <span>{{ $product->category->name }}</span>
                            <small>For {{ $product->animalCategory?->name ?? 'all pets' }}</small>
                        </div>
                    </td>
                    <td class="px-num"><b>{{ ks($product->price) }}</b></td>
                    <td>
                        <div class="px-stock px-stock-{{ $level }}">
                            <div class="px-stock-top">
                                <b>{{ number_format($qty) }}</b>
                                <span>{{ ['out' => 'Out of stock', 'low' => 'Low stock', 'ok' => 'In stock'][$level] }}</span>
                            </div>
                            <div class="px-meter"><i style="width:{{ $fill }}%"></i></div>
                            <small>Reorder at {{ $reorder }}</small>
                        </div>
                    </td>
                    <td>
                        <span class="px-status {{ $product->is_active ? 'is-on' : 'is-off' }}"><i></i>{{ $product->is_active ? 'In shop' : 'Hidden' }}</span>
                    </td>
                    <td class="px-right">
                        <div class="px-actions">
                            <a class="px-icon-btn" href="{{ route('admin.products.edit', $product) }}" title="Edit {{ $product->name }}" aria-label="Edit {{ $product->name }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </a>
                            @if ($product->is_active)
                            <a class="px-icon-btn px-icon-danger" href="{{ route('admin.products.delete', $product) }}" title="Remove {{ $product->name }} from the shop (status → Hidden)" aria-label="Remove {{ $product->name }} from the shop">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="px-empty">
                            <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/></svg>
                            <b>No products found</b>
                            <span>{{ request('q') || $stockFilter ? 'Try a different search or filter.' : 'This category has no products yet.' }}</span>
                            <a class="btn btn-coral btn-sm" href="{{ route('admin.products.create', ['category' => $category?->product_category_id]) }}">+ Add product</a>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($products->hasPages())
        <div class="px-foot">
            <span>Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}</span>
            {{ $products->links() }}
        </div>
    @endif
</section>
@endsection
