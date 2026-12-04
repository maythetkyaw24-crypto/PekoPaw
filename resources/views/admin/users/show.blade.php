@extends('layouts.admin')
@section('title', $user->name)

@section('content')
<div class="page-title">
    <h1>{{ $user->name }}</h1>
    <div class="row">
        <span class="badge">{{ label($user->role) }}</span>
        <span class="badge {{ $user->is_active ? 'badge-active' : 'badge-closed' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
</div>

<div class="grid grid-2" style="align-items:start">
    <div class="stack">
        <div class="card">
            <h3>Profile &amp; addresses</h3>
            <p style="margin:0">{{ $user->email }}<br>{{ $user->phone ?? '—' }}<br>Joined {{ $user->created_at->format('j M Y') }}</p>
            @forelse ($user->addresses as $a)
                <p class="small" style="margin:10px 0 0">{{ $a->fullAddress() }} @if ($a->is_default)<span class="badge badge-available">Default</span>@endif</p>
            @empty
                <p class="small muted" style="margin:10px 0 0">No saved addresses.</p>
            @endforelse
        </div>

        {{-- v3 sign-in lock: 3 wrong passwords → locked. Unlock after checking who is asking (call the phone on the account). --}}
        @if ($user->isLocked() || $user->unlock_requested_at)
            <div class="action-box stack" style="border-color:#E8B9A8;background:#FFF7F4">
                <h3 style="margin:0">🔒 Sign-in locked</h3>
                <p class="small" style="margin:0">
                    @if ($user->isLocked()) Locked after {{ config('shop.security.max_attempts') }} wrong passwords – unlocks by itself in {{ $user->lockMinutesLeft() }} min.
                    @else The lock has ended, but the user asked for help. @endif
                    @if ($user->unlock_requested_at)<br><b>Unlock requested</b> {{ $user->unlock_requested_at->diffForHumans() }}@if ($user->unlock_request_note): “{{ $user->unlock_request_note }}”@endif @endif
                </p>
                <p class="xs muted" style="margin:0">Before unlocking, call <b>{{ $user->phone ?: 'the customer' }}</b> to check it is really them. Unlocking only lets them try again – they still need their password or “Forgot password”.</p>
                <form method="POST" action="{{ route('admin.users.unlock', $user) }}" data-confirm="Unlock {{ $user->name }}?">
                    @csrf @method('PATCH')
                    <button class="btn btn-coral" type="submit">Unlock account</button>
                </form>
            </div>
        @endif

        {{-- Action = Account → Account Active? → Deactivate / Activate → Save status & notify user --}}
        <div class="action-box stack">
            <h3 style="margin:0">Account</h3>
            <p class="small" style="margin:0">
                @if ($user->is_active) This account is active. Deactivating stops the user from logging in.
                @else This account is inactive. Activating lets the user log in again. @endif
            </p>
            <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ $user->name }}?">
                @csrf @method('PATCH')
                <button class="btn {{ $user->is_active ? 'btn-light' : 'btn-coral' }}" type="submit" @if ($user->is_active) style="color:var(--red)" @endif>
                    {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                </button>
            </form>
            <p class="small muted" style="margin:0">The user receives a notice about the change.</p>
        </div>

        {{-- Action = Pet → Select pet → View pet details & booking history --}}
        <div class="card">
            <h3>Pets <span class="small muted">(select a pet to view details)</span></h3>
            @forelse ($user->pets as $pet)
                <a class="list-row" href="{{ route('admin.users.pet', [$user, $pet]) }}" style="margin-bottom:8px;text-decoration:none;color:inherit">
                    <span class="pet-avatar">{{ strtoupper(substr($pet->name, 0, 1)) }}</span>
                    <span style="flex:1"><b>{{ $pet->name }}</b> · {{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Unknown breed' }}<br>
                        <span class="small muted">{{ label($pet->gender) }} @if ($pet->sizeLabel()) · {{ $pet->sizeLabel() }} @endif @if ($pet->ageLabel()) · {{ $pet->ageLabel() }} @endif</span></span>
                    <span class="small" style="color:var(--coral-dark);font-weight:700">View →</span>
                </a>
            @empty
                <p class="muted" style="margin:0">No pets.</p>
            @endforelse
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h3>Recent orders</h3>
            @forelse ($orders as $o)
                <div class="row between small" style="padding:6px 0;border-top:1px solid var(--line)">
                    <a href="{{ route('admin.orders.show', $o) }}">{{ $o->code() }}</a><span>{{ ks($o->total_amount) }}</span><span class="badge badge-{{ $o->order_status }}">{{ label($o->order_status) }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0">No orders.</p>
            @endforelse
        </div>
        <div class="card">
            <h3>Recent bookings</h3>
            @forelse ($bookings as $b)
                <div class="row between small" style="padding:6px 0;border-top:1px solid var(--line)">
                    <a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code() }}</a><span>{{ $b->title() }} · {{ $b->pet->name }}</span><span class="badge badge-{{ $b->booking_status }}">{{ label($b->booking_status) }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0">No bookings.</p>
            @endforelse
        </div>
        <a class="btn btn-light" href="{{ route('admin.users.index') }}" style="align-self:flex-start">Finish – back to user list</a>
    </div>
</div>
@endsection
