@extends('layouts.app')
@section('title', 'Dashboard')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['User dashboard']],
        'title' => 'Welcome back, <em>'.e($user->name).'</em>',
        'sub' => 'What would you like to do for your pet today?',
        'aside' => '<a class="btn btn-ghost" href="'.route('profile').'">Manage profile <span class="arrow" aria-hidden="true"></span></a>',
        'photo' => pp_photo('hero-cat-dog', 900), 'photo2' => pp_photo('kitten-paw', 400),
        'photoNote' => ['Your pets', $pets->count().' '.\Illuminate\Support\Str::plural('pet', $pets->count()).' on your account'],
    ])
@endsection

@section('content')
<div data-live="dashboard">
<section class="section" style="padding-top:10px">
    <div class="container">
        <div class="grid g3">
            @foreach ([
                ['Shop', 'Product shopping', 'Food, toys, grooming supplies and accessories, delivered to your address.', route('shop.index'), 'Browse products'],
                ['Spa', 'Spa booking', 'Grooming packages and individual services. Pick a date and time slot.', route('spa.pet'), 'Book spa'],
                ['Pet hotel', 'Resort booking', 'Cozy rooms and suites. Choose check-in and check-out dates.', route('hotel.index'), 'Book a stay'],
            ] as $k => [$tag, $title, $text, $url, $cta])
                <article class="card svc-card">
                    <div class="img-ph ph" aria-hidden="true" style="background-image:url('{{ pp_photo(['corgi-shop', 'spa-towel', 'cat-blanket'][$k], 700) }}')"><span class="tag svc-tag">{{ $tag }}</span></div>
                    <div class="in">
                        <span class="eyebrow" style="font-size:10px">{{ $tag }}</span>
                        <h3 style="margin:0">{{ $title }}</h3>
                        <p class="small" style="margin:0 0 10px">{{ $text }}</p>
                        <a class="btn btn-primary btn-block" href="{{ $url }}" style="margin-top:auto">{{ $cta }} <span class="arrow" aria-hidden="true"></span></a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="layout-side" style="margin-top:24px">
            <div class="stack" style="gap:20px">
                <div class="card">
                    <div class="card-head"><h3>Upcoming bookings</h3><a class="link" href="{{ route('history', ['tab' => 'spa']) }}">View all</a></div>
                    <div class="stack" style="gap:10px">
                        @forelse ($upcoming as $b)
                            <a class="list-row" href="{{ route('account.bookings.show', $b) }}" style="text-decoration:none">
                                <span class="date-chip"><small>{{ $b->startsAt()->format('M') }}</small><b>{{ $b->startsAt()->format('d') }}</b></span>
                                <span style="flex:1;min-width:180px">
                                    <b style="font:700 15.5px var(--sans);color:var(--text)">{{ $b->booking_type === 'spa' ? 'Spa' : 'Pet Hotel' }} · {{ $b->title() }}</b><br>
                                    <span class="xs muted">{{ $b->petNames() }} ·
                                        @if ($b->booking_type === 'spa'){{ $b->spaTimeLabel() }}@else{{ $b->nights() }} {{ \Illuminate\Support\Str::plural('night', $b->nights()) }} @endif
                                        · Token {{ $b->token }}</span>
                                </span>
                                @if ($b->depositPaid())<span class="badge badge-paid">Deposit paid</span>@else<span class="badge badge-pending">Deposit due</span>@endif
                            </a>
                        @empty
                            <p class="small muted" style="margin:0">No upcoming bookings. <a href="{{ route('spa.pet') }}">Book a spa day</a> or <a href="{{ route('hotel.index') }}">a hotel stay</a>.</p>
                        @endforelse
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h3>Recent orders</h3><a class="link" href="{{ route('history') }}">Order history</a></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                            <tbody>
                            @forelse ($orders as $o)
                                <tr>
                                    <td><a href="{{ route('account.orders.show', $o) }}" style="font-weight:700">{{ $o->code() }}</a></td>
                                    <td>{{ $o->created_at->format('j M Y') }}</td>
                                    <td>{{ $o->items_count }} items</td>
                                    <td>{{ ks($o->total_amount) }}</td>
                                    <td><span class="badge badge-{{ $o->payment_status !== 'paid' && $o->order_status === 'pending' ? 'unpaid' : $o->order_status }}">{{ $o->payment_status !== 'paid' && $o->order_status === 'pending' ? 'Not paid' : label($o->order_status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="muted">No orders yet. <a href="{{ route('shop.index') }}">Visit the shop</a></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="stack" style="gap:20px">
                <div class="card">
                    <div class="card-head"><h3>My pets</h3><a class="link" href="{{ route('profile') }}#pets">Manage</a></div>
                    <div class="stack" style="gap:12px">
                        @foreach ($pets as $pet)
                            <div class="row" style="flex-wrap:nowrap">
                                <span class="pet-avatar {{ $pet->animalCategory->name === 'Cat' ? 'cat' : '' }}" aria-hidden="true">@include('partials.pet-icon', ['cat' => $pet->animalCategory->name === 'Cat'])</span>
                                <span><b style="color:var(--text)">{{ $pet->name }}</b><br><span class="xs muted">{{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Mixed' }}</span></span>
                            </div>
                        @endforeach
                        <a class="btn btn-ghost btn-block" href="{{ route('pets.create', ['back' => route('dashboard')]) }}">+ Add a pet</a>
                    </div>
                </div>
                <nav class="card" aria-label="Account">
                    <h3>Account</h3>
                    <div class="stack" style="gap:0">
                        @foreach ([['Account details', route('profile')], ['Delivery addresses', route('profile').'#addresses'], ['My cart', route('cart.index')], ['Orders & bookings', route('history')], ['Notifications', route('account.notifications')]] as [$t, $u])
                            <a href="{{ $u }}" class="row between" style="padding:11px 0;border-bottom:1px solid var(--line);color:var(--text);text-decoration:none;font-size:14px">{{ $t }} <span style="color:var(--orange)">→</span></a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}" style="padding-top:12px">@csrf<button class="link link-danger" type="submit">Log out</button></form>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</section>
</div>
@endsection
