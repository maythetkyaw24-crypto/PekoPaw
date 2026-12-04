@extends('layouts.admin')
@section('title', $pet->name)

@section('content')
<div class="page-title">
    <h1>{{ $pet->name }}</h1>
    <a class="btn btn-light btn-sm" href="{{ route('admin.users.show', $user) }}">← {{ $user->name }}</a>
</div>

<div class="grid grid-2" style="align-items:start">
    <div class="card stack">
        <h3>Pet details <span class="small muted">(view only – owners update their own pets)</span></h3>
        <div class="row" style="flex-wrap:nowrap">
            <span class="pet-avatar" style="width:64px;height:64px;font-size:26px;border-radius:20px">{{ strtoupper(substr($pet->name, 0, 1)) }}</span>
            <div>
                <b style="font-size:18px">{{ $pet->name }}</b><br>
                <span class="muted">{{ $pet->animalCategory->name }} · {{ $pet->breed ?? 'Unknown breed' }}</span>
            </div>
        </div>
        <div class="row between"><span>Gender</span><b>{{ label($pet->gender) }}</b></div>
        <div class="row between"><span>Age</span><b>{{ $pet->ageLabel() ?? '—' }}@if ($pet->date_of_birth) <span class="small muted">(born ~{{ $pet->date_of_birth->format('M Y') }})</span>@endif</b></div>
        <div class="row between"><span>Size</span><b>{{ $pet->sizeLabel(true) ?? '—' }}</b></div>
        <div><span>Medical notes</span><p style="margin:4px 0 0">{{ $pet->medical_notes ?: 'None' }}</p></div>
        <div class="row between small muted"><span>Owner</span><span>{{ $user->name }} · {{ $user->phone }}</span></div>
    </div>

    <div class="card">
        <h3>Booking history</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Booking</th><th>Service</th><th>When</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code() }}</a></td>
                        <td>{{ $b->title() }}</td>
                        <td class="small">{{ $b->serviceDateLabel() }}</td>
                        <td>{{ ks($b->total_amount) }}</td>
                        <td><span class="badge badge-{{ $b->booking_status }}">{{ label($b->booking_status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No bookings for {{ $pet->name }} yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
