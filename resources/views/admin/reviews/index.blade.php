@extends('layouts.admin')
@section('title', 'Reviews')

@section('content')
<div class="page-title">
    <h1>Product reviews</h1>
    <span class="pill">Average rating: <b>{{ $average ?: '—' }}</b> / 5</span>
</div>

<div class="card table-wrap">
    <table>
        <thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Visible</th><th></th></tr></thead>
        <tbody>
        @forelse ($reviews as $r)
            <tr>
                <td><b>{{ $r->product->name }}</b></td>
                <td>{{ $r->user->name }}<br><span class="small muted">{{ $r->created_at->format('j M Y') }}</span></td>
                <td><span role="img" aria-label="{{ $r->rating }} out of 5 stars" style="color:#E0A100">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</span></td>
                <td style="max-width:360px">{{ $r->comment }}</td>
                <td><span class="badge {{ $r->is_visible ? 'badge-active' : 'badge-closed' }}">{{ $r->is_visible ? 'Visible' : 'Hidden' }}</span></td>
                <td>
                    <form method="POST" action="{{ route('admin.reviews.toggle', $r) }}">@csrf @method('PATCH')
                        <button class="link-btn" type="submit">{{ $r->is_visible ? 'Hide' : 'Show' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No reviews yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $reviews->links() }}
@endsection
