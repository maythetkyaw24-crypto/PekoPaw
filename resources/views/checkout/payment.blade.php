@extends('layouts.app')
@section('title', 'Payment method')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Cart', route('cart.index')], [$order ? 'Order '.$order->code() : 'Order & invoice', $order ? route('account.orders.show', $order) : route('checkout.invoice')], ['Payment']],
        'title' => 'Select payment <em>method</em>',
        'sub' => 'You will confirm the payment on the next screen.',
        ] + \App\Support\Wizard::shop(4, $order !== null) + [
    ])
@endsection

@section('content')
@php
    $sub = $cart ? $cart->subtotal() : (float) $order->subtotal;
    $count = $cart ? $cart->items->sum('quantity') : $order->items->sum('quantity');
@endphp
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ $order ? route('orders.pay', $order) : route('checkout.place') }}" class="container layout-side" data-method-form>
        @csrf
        <div class="card">
            <h3>Payment method</h3>
            @include('partials.methods', ['amount' => $sub + $deliveryFee])
            @unless ($order)
                <div class="field" style="margin-top:18px"><label for="customer_note">Note for us (optional)</label><textarea id="customer_note" name="customer_note" placeholder="e.g. Please call before delivery">{{ old('customer_note') }}</textarea></div>
            @endunless
        </div>

        <aside class="card sticky">
            <h3>{{ $order ? 'Order '.$order->code() : 'Your order' }}</h3>
            <div class="sum-row"><span>Items ({{ $count }})</span><b>{{ ks($sub) }}</b></div>
            <div class="sum-row"><span>Delivery fee</span><b>{{ ks($deliveryFee) }}</b></div>
            <div style="padding:12px 0;border-bottom:1px solid var(--line)">
                <span class="label">Deliver to</span>
                <span class="small">{{ $order ? $order->delivery_address : $address->fullAddress() }}</span>
                @unless ($order)<a class="small" href="{{ route('checkout.address') }}" style="font-weight:600;margin-left:6px">Change</a>@endunless
            </div>
            <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b>{{ ks($sub + $deliveryFee) }}</b></div>
            <button class="btn btn-primary btn-block" type="submit"><span data-pay-label>Pay now</span> <span class="arrow" aria-hidden="true"></span></button>
            <p class="xs muted center" style="margin:10px 0 0">Your order and invoice are saved when you continue.</p>
        </aside>
    </form>
</section>
@endsection
