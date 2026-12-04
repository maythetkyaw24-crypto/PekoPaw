@extends('layouts.admin')
@section('title', 'Delete product')

@section('content')
<div class="page-title"><h1>Confirm delete?</h1></div>

<div class="card" style="max-width:720px">
    <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
        <img src="{{ $product->imageSrc() }}" alt="" style="width:96px;height:96px;border-radius:18px;object-fit:cover">
        <div>
            <h2 style="font-size:26px;margin:0">{{ $product->name }}</h2>
            <p style="margin:4px 0 0">{{ $product->category->name }} · {{ $product->sku }} · {{ ks($product->price) }} · {{ $product->inventory->stock_quantity ?? 0 }} in stock</p>
        </div>
    </div>

    <div class="alert alert-warning" style="margin:20px 0">
        The product is removed from the shop and its status changes to <b>Hidden</b>. Customers can no longer see it, add it to a cart or buy it.
        It is <b>not</b> deleted from the database: its stock record, {{ $product->reviews_count }} review(s)@if ($soldCount) and {{ $soldCount }} past sale(s)@endif are kept.
        You can show it again any time by editing the product.
    </div>

    <div class="row">
        <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
            @csrf @method('DELETE')
            <button class="btn btn-coral" type="submit">Yes, remove from shop</button>
        </form>
        <a class="btn btn-light" href="{{ route('admin.products.index', ['category' => $product->product_category_id]) }}">No, back to product list</a>
    </div>
</div>
@endsection
