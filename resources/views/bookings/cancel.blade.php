@extends('layouts.app')
@section('title', 'Cancel booking')

@php
    $free = $booking->freeCancellation();
    $paid = $booking->paidAmount();
    $method = $booking->payments->where('payment_status', 'paid')->first()?->payment_method;
@endphp

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Order history', route('history', ['tab' => $booking->booking_type])], ['Booking '.$booking->code(), route('account.bookings.show', $booking)], ['Cancel']],
        'title' => 'Cancel this <em>booking</em>?',
        'sub' => 'Please review the details and refund before you confirm.',
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('bookings.cancel.confirm', $booking) }}" class="container layout-side" data-confirm="Cancel booking {{ $booking->code() }}? This cannot be undone.">
        @csrf
        <div class="stack" style="gap:20px">
            <div class="card">
                <div class="card-head"><h3>{{ $booking->booking_type === 'spa' ? 'Spa' : 'Pet hotel' }} · {{ $booking->title() }}</h3>
                    <span class="badge badge-confirmed">Token {{ $booking->token }}</span></div>
                @include('bookings._details')
            </div>
            <div class="card">
                <div class="field">
                    <label for="reason">Reason for cancelling</label>
                    <select id="reason" name="reason" required>
                        <option value="">Choose a reason…</option>
                        @foreach (['Change of plans', 'My pet is unwell', 'Booked the wrong date', 'Found another option', 'Other'] as $r)
                            <option @selected(old('reason') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                    @error('reason')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field" style="margin:0"><label for="comments">Comments (optional)</label><textarea id="comments" name="comments" maxlength="400">{{ old('comments') }}</textarea></div>
            </div>
        </div>

        <aside class="card sticky">
            <h3>Refund</h3>
            <div class="sum-row"><span>Deposit paid</span><b>{{ ks($paid) }}</b></div>
            <div class="sum-row"><span>Cancellation fee</span><b>{{ ks($free ? 0 : $paid) }}</b></div>
            <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Refund{{ $method && $free && $paid ? ' to '.$method : '' }}</b><b>{{ ks($free ? $paid : 0) }}</b></div>
            <p class="xs muted">Free cancellation up to {{ config('shop.free_cancel_hours') }} hours before the booking. Refunds reach your wallet or card within 3–5 working days.
                @unless ($free) <b>This booking starts in less than {{ config('shop.free_cancel_hours') }} hours, so the deposit is kept.</b>@endunless</p>
            <a class="btn btn-ghost btn-block" href="{{ route('account.bookings.show', $booking) }}">Keep booking</a>
            <button class="btn btn-danger btn-block" type="submit" style="margin-top:10px">Yes, cancel booking</button>
        </aside>
    </form>
</section>
@endsection
