@extends('layouts.admin')
@section('title', 'Users & pets')

@section('content')
<div class="page-title"><h1>Users &amp; pets</h1></div>

<form method="GET" class="card bk-filters" role="search">
    <div class="field bk-search"><label for="q">Search user</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Name, email or phone – e.g. Ma Thida, 09-333…" autofocus></div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            @foreach (\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ label($r) }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="status">Account</label>
        <select id="status" name="status"><option value="">All</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive only</option><option value="locked" @selected(request('status') === 'locked')>Locked / asking to unlock</option></select>
    </div>
    <button class="btn btn-coral bk-filter-btn" type="submit">Search</button>
</form>

@if ($notFound)
    <div class="alert alert-error" role="alert">
        User not found for "{{ request('q') }}". Check the spelling and <a href="{{ route('admin.users.index') }}">search again</a>.
    </div>
@endif

<div class="card table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Contact</th><th>Role</th><th>Account</th><th>Pets</th><th>Orders</th><th>Bookings</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><b>{{ $u->name }}</b><br><span class="small muted">Joined {{ $u->created_at->format('j M Y') }}</span></td>
                <td>{{ $u->email }}<br><span class="small muted">{{ $u->phone }}</span></td>
                <td><span class="badge">{{ label($u->role) }}</span></td>
                <td><span class="badge {{ $u->is_active ? 'badge-active' : 'badge-closed' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span>
                    @if ($u->unlock_requested_at)<br><span class="badge badge-closed" style="margin-top:4px">🔒 Asks to unlock</span>
                    @elseif ($u->isLocked())<br><span class="badge badge-closed" style="margin-top:4px">🔒 Locked {{ $u->lockMinutesLeft() }} min</span>@endif</td>
                <td>{{ $u->pets_count }}</td>
                <td>{{ $u->orders_count }}</td>
                <td>{{ $u->bookings_count }}</td>
                <td><a class="btn btn-light btn-sm" href="{{ route('admin.users.show', $u) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No users.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $users->links() }}
@endsection
