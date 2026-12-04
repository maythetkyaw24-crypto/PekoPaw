@extends('layouts.app')
@section('title', 'Booking '.$booking->code())

@php
    $isSpa = $booking->booking_type === 'spa';
    $deposit = $booking->payments->where('payment_status', 'paid')->sortBy('paid_at')->first();
    $refunded = $booking->payments->where('payment_status', 'refunded')->first();
    $hasDeposit = $booking->depositPaid();
    $review = $booking->payments->first(fn ($p) => $p->awaitingVerification());   // QR / transfer sent, admin checking
    $headline = match (true) {
        $booking->booking_status === 'cancelled' => 'This booking was <em>cancelled</em>',
        $booking->booking_status === 'completed' => 'Thank you for <em>visiting</em>!',
        ! $hasDeposit && $review => 'Your deposit is <em>being verified</em>',
        ! $hasDeposit => 'Your booking is <em>waiting for the deposit</em>',
        $booking->booking_status === 'pending' => 'Your '.($isSpa ? 'spa' : 'resort').' booking is <em>reserved</em>',
        default => 'Your '.($isSpa ? 'spa' : 'resort').' booking is <em>confirmed</em>',
    };
@endphp

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Order history', route('history', ['tab' => $booking->booking_type])], ['Booking '.$booking->code()]],
        'eyebrow' => $hasDeposit ? 'Deposit received' : null,
        'title' => $headline,
        'sub' => $booking->booking_status === 'cancelled' ? 'The slot was released.' : 'Show your token at the counter when you arrive.',
        'steps' => ['Booking details', '30% deposit', 'Booking token'], 'step' => $hasDeposit ? 4 : 2,
    ])
@endsection

@section('content')
<div data-live="booking">
<section class="section" style="padding-top:10px">
    <div class="container layout-side">
        <div class="stack" style="gap:20px">
            <div class="card receipt">
                <div class="receipt-head">
                    <div><span class="eyebrow">Booking details</span><h2>{{ $booking->code() }}</h2></div>
                    <div class="row">
                        <span class="badge badge-{{ $booking->booking_status }}">{{ $booking->booking_status === 'pending' && $hasDeposit ? 'Waiting for confirmation' : label($booking->booking_status) }}</span>
                        @if ($hasDeposit)<span class="badge badge-paid">Deposit paid</span>@endif
                    </div>
                </div>
                <div class="receipt-body">
                    @include('bookings._details')
                    <div class="meta" style="grid-template-columns:1fr"><div><span>Location</span><b>{{ config('shop.address') }}</b></div></div>
                    @if ($isSpa)
                        @foreach ($booking->items as $item)<div class="sum-row"><span>{{ $item->item_name }}</span><b>{{ ks($item->price) }}</b></div>@endforeach
                    @endif
                    <div class="sum-row"><span>Booking total</span><b>{{ ks($booking->total_amount) }}</b></div>
                    @if ($deposit)<div class="sum-row"><span>Deposit paid (30%) · {{ $deposit->payment_method }} · {{ $deposit->transaction_reference }}</span><b>{{ ks($deposit->amount) }}</b></div>@endif
                    @if ($refunded)<div class="sum-row"><span>Deposit refunded</span><b>{{ ks($refunded->amount) }}</b></div>@endif
                    @if ($booking->booking_status !== 'cancelled')
                        <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">{{ $booking->balanceAmount() > 0 ? 'Remaining · pay in cash on arrival' : 'Fully paid' }}</b><b>{{ ks($booking->balanceAmount()) }}</b></div>
                    @else
                        <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Nothing to pay · booking cancelled</b><b>{{ ks(0) }}</b></div>
                    @endif
                </div>
            </div>

            <div class="card">
                <h3>When you arrive</h3>
                <ol class="steps-list">
                    <li>Show your booking token</li>
                    <li>Staff check the token</li>
                    <li>Pay the remaining balance in cash</li>
                    <li>Hand over your pet {{ $isSpa ? 'for grooming' : 'and settle them into the room' }}</li>
                </ol>
                <p class="xs muted" style="margin:6px 0 0">If the token doesn’t match, we can’t process the booking. Contact us at {{ config('shop.phone') }}.</p>
            </div>
        </div>

        <aside class="stack sticky">
            @if ($booking->booking_status === 'cancelled')
                <div class="card"><b style="color:var(--text)">Booking cancelled.</b><p class="small" style="margin:6px 0 0">{{ $refunded ? 'Your deposit will be refunded in 3–5 working days.' : 'No refund for this booking.' }}</p></div>
            @elseif (! $hasDeposit && $review)
                <div class="card status-card">
                    <h3 style="margin:0 0 4px">Payment being verified</h3>
                    <p class="small" style="margin:0">{{ ks($review->amount) }} with {{ $review->payment_method }} · Ref {{ $review->transaction_reference }}<br>Sent {{ $review->submitted_at->diffForHumans() }}. You will get a notification when it is checked.</p>
                    @if ($review->receipt_image)<a class="small" href="{{ route('pay.proof', $review) }}" target="_blank" rel="noopener">View your screenshot</a>@endif
                </div>
            @elseif (! $hasDeposit)
                <div class="card">
                    <h3>Deposit needed</h3>
                    <p class="small">Pay {{ ks($booking->depositAmount()) }} to keep your slot.</p>
                    <a class="btn btn-primary btn-block" href="{{ route('bookings.deposit', $booking) }}">Pay 30% deposit <span class="arrow" aria-hidden="true"></span></a>
                </div>
            @else
                <div class="token-card">
                    <small>Your booking token</small>
                    <div class="token">{{ $booking->token }}</div>
                    <div class="valid">Valid for {{ $booking->startsAt()?->format('j M Y, g:i A') }}</div>
                    <button class="btn btn-ghost btn-sm" type="button" data-copy="{{ $booking->token }}" style="margin-top:14px">Copy token</button>
                </div>
                @if ($booking->booking_status === 'pending')<p class="xs muted center" style="margin:0">Our team will confirm your booking shortly – you’ll get a notification.</p>@endif
            @endif
            <button class="btn btn-ghost" type="button" onclick="window.print()">Download receipt</button>
            <a class="btn btn-primary" href="{{ route('history', ['tab' => $booking->booking_type]) }}">View in order history <span class="arrow" aria-hidden="true"></span></a>
            @if ($booking->canBeCancelledByCustomer())
                <div class="card">
                    <b style="color:var(--text);font:700 16px var(--sans)">Need to cancel?</b>
                    <p class="xs muted">Free cancellation up to {{ config('shop.free_cancel_hours') }} hours before. After that the deposit is kept.</p>
                    <a class="btn btn-danger btn-block" href="{{ route('bookings.cancel', $booking) }}">Cancel booking</a>
                </div>
            @endif
        </aside>
    </div>
</section>
</div>
@endsection
