@extends('layouts.app')
@section('title', 'Pay 30% deposit')

@php
    $isSpa = $booking->booking_type === 'spa';
    $wizard = $isSpa ? \App\Support\Wizard::spa(4, $booking) : \App\Support\Wizard::hotel(3, null, $booking);
@endphp

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Dashboard', route('dashboard')], [$isSpa ? 'Spa' : 'Pet Hotel', $isSpa ? route('spa.pet') : route('hotel.index')], ['Booking '.$booking->code()]],
        'eyebrow' => ($isSpa ? 'Spa booking' : 'Hotel booking').' · '.$booking->code(),
        'title' => 'Pay a 30% deposit to <em>confirm</em>',
        'sub' => 'Your '.($isSpa ? 'time' : 'room').' is held for '.config('shop.unpaid_hold_minutes').' minutes – pay the deposit to keep it. Need to change something? Click an earlier step above.',
    ] + $wizard + [
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('bookings.deposit.pay', $booking) }}" class="container layout-side" data-method-form>
        @csrf
        <div class="stack" style="gap:20px">
            <div class="card">
                <h3>Booking summary</h3>
                @include('bookings._details')
                @if ($isSpa)
                    <div class="table-wrap" style="margin-top:8px"><table><tbody>
                        @foreach ($booking->items as $item)<tr><td>{{ $item->item_name }} <span class="xs muted">({{ $item->item_type === 'package' ? 'package' : 'add-on' }})</span></td><td class="num">{{ ks($item->price) }}</td></tr>@endforeach
                    </tbody></table></div>
                @endif
            </div>
            <div class="card">
                <h3>Payment method for the deposit</h3>
                @include('partials.methods', ['amount' => $booking->depositAmount()])
            </div>
        </div>

        <aside class="card sticky">
            <h3>Deposit bill</h3>
            <div class="sum-row"><span>Booking total</span><b>{{ ks($booking->total_amount) }}</b></div>
            <div class="sum-row"><span>Deposit (30%)</span><b>{{ ks($booking->depositAmount()) }}</b></div>
            <div class="sum-row"><span>Pay at the counter (70%)</span><b>{{ ks($booking->total_amount - $booking->depositAmount()) }}</b></div>
            <div class="deposit-box"><div><small>Deposit due now</small><b>{{ ks($booking->depositAmount()) }}</b></div><span aria-hidden="true">→</span></div>
            <button class="btn btn-primary btn-block" type="submit"><span data-pay-label>Pay deposit</span> <span class="arrow" aria-hidden="true"></span></button>
            <p class="xs muted" style="margin:10px 0 0">Free cancellation up to {{ config('shop.free_cancel_hours') }} hours before. After that the deposit is kept.</p>
        </aside>
    </form>
</section>
@endsection
