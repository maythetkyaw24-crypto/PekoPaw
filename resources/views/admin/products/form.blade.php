@extends('layouts.admin')
@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
<div class="page-title"><h1>{{ $product->exists ? 'Edit product' : 'Add product' }}</h1></div>

<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="card" style="max-width:900px">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $product->name) }}" required></div>
        <div class="field"><label for="sku">SKU</label><input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required></div>
        <div class="field">
            <label for="product_category_id">Category</label>
            <select id="product_category_id" name="product_category_id" required>
                @foreach ($categories as $c)
                    <option value="{{ $c->product_category_id }}" @selected(old('product_category_id', $product->product_category_id) == $c->product_category_id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="animal_category_id">For</label>
            <select id="animal_category_id" name="animal_category_id">
                <option value="">Cats &amp; dogs</option>
                @foreach ($animals as $a)
                    <option value="{{ $a->animal_category_id }}" @selected(old('animal_category_id', $product->animal_category_id) == $a->animal_category_id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label for="price">Price (Ks)</label><input id="price" type="number" step="1" min="0" name="price" value="{{ old('price', $product->price) }}" required></div>
        <div class="field"><label for="stock_quantity">Stock quantity</label><input id="stock_quantity" type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->inventory->stock_quantity ?? 0) }}" required></div>
        <div class="field"><label for="reorder_level">Reorder level</label><input id="reorder_level" type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $product->inventory->reorder_level ?? 5) }}" required></div>
        <div class="field"><label for="image">Image</label><input id="image" type="file" name="image" accept="image/*"></div>
    </div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $product->description) }}</textarea></div>
    <label class="check field"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Show in shop</label>
    <div class="row">
        <button class="btn btn-coral" type="submit">Save product</button>
        <a class="btn btn-light" href="{{ route('admin.products.index') }}">Cancel</a>
    </div>
</form>
@endsection
