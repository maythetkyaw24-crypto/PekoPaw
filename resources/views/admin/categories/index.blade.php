@extends('layouts.admin')
@section('title', 'Categories')

@section('content')
<div class="page-title"><h1>Product categories</h1></div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));align-items:start">
    <div class="card table-wrap" style="grid-column:span 2;min-width:0">
        <table>
            <thead><tr><th>Name</th><th>Products</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($categories as $c)
                <tr>
                    <td><b>{{ $c->name }}</b><br><span class="small muted">/{{ $c->slug }}</span></td>
                    <td>{{ $c->products_count }}</td>
                    <td><span class="badge {{ $c->is_active ? 'badge-active' : 'badge-closed' }}">{{ $c->is_active ? 'Active' : 'Hidden' }}</span></td>
                    <td>
                        <details class="inline-edit">
                            <summary>Edit</summary>
                            <form method="POST" action="{{ route('admin.categories.update', $c) }}">
                                @csrf @method('PUT')
                                <div class="field"><label for="name-{{ $c->product_category_id }}">Name</label><input id="name-{{ $c->product_category_id }}" name="name" value="{{ $c->name }}" required></div>
                                <div class="field"><label for="desc-{{ $c->product_category_id }}">Description</label><input id="desc-{{ $c->product_category_id }}" name="description" value="{{ $c->description }}"></div>
                                <label class="check field"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Active</label>
                                <button class="btn btn-coral btn-sm" type="submit">Save</button>
                            </form>
                            @if (! $c->products_count)
                                <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Delete {{ $c->name }}?" style="margin-top:8px">
                                    @csrf @method('DELETE')<button class="link-btn" type="submit">Delete</button>
                                </form>
                            @endif
                        </details>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card">
        @csrf
        <h3>Add category</h3>
        <div class="field"><label for="new-name">Name</label><input id="new-name" name="name" required></div>
        <div class="field"><label for="new-desc">Description</label><textarea id="new-desc" name="description"></textarea></div>
        <button class="btn btn-coral" type="submit">Add</button>
    </form>
</div>
@endsection
