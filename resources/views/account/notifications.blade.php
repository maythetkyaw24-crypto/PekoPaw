@extends('layouts.app')
@section('title', 'Notifications')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], ['Notifications']],
        'title' => 'Your <em>notifications</em>',
        'sub' => 'Updates about your orders and bookings from the Peko Paw team.',
    ])
@endsection

@section('content')
<div data-live="notifications">
<section class="section" style="padding-top:10px">
    <div class="narrow stack">
        @forelse ($notifications as $n)
            <div class="card row between" style="padding:18px 20px">
                <div style="flex:1 1 300px">
                    <b style="font:700 15.5px var(--sans);color:var(--text)">{{ $n->data['title'] ?? 'Notice' }}</b>
                    <p class="small" style="margin:4px 0 0">{{ $n->data['message'] ?? '' }}</p>
                    <span class="xs muted">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                @if (! empty($n->data['url']))<a class="btn btn-ghost btn-sm" href="{{ $n->data['url'] }}">View</a>@endif
            </div>
        @empty
            <div class="card center"><p class="muted" style="margin:0">No notifications yet.</p></div>
        @endforelse
        {{ $notifications->links() }}
    </div>
</section>
</div>
@endsection
