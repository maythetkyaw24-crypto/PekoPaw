@extends('layouts.app')
@section('title', 'Review your order')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Cart', route('cart.index')], ['Order & invoice']],
        'title' => 'Review your <em>order</em>',
        'sub' => 'Check your items and invoice before adding a delivery address.',
        ] + \App\Support\Wizard::shop(2) + [
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="container layout-side">
        <div class="card receipt">
            <div class="receipt-head">
                <div>
                    <span class="eyebrow">Invoice</span>
                    <h2>Draft invoice</h2>
                    <span class="xs muted">Issued {{ now()->format('j M Y, g:i A') }}</span>
                </div>
                <span class="badge badge-pending">Awaiting delivery &amp; payment</span>
            </div>
            <div class="receipt-body">
                <div class="meta" style="grid-template-columns:1fr 1fr">
                    <div><span>Billed to</span><b>{{ auth()->user()->name }}</b><br><span class="xs muted" style="letter-spacing:0;text-transform:none;color:var(--muted);font-weight:400">{{ auth()->user()->phone }} · {{ auth()->user()->email }}</span></div>
                    <div><span>From</span><b>Peko Paw – Pet Care &amp; Pet Hotel</b><br><span class="xs muted" style="letter-spacing:0;text-transform:none;color:var(--muted);font-weight:400">{{ config('shop.address') }} · {{ config('shop.phone') }}</span></div>
                </div>
                @include('checkout._lines', ['cart' => $cart, 'order' => null])
            </div>
        </div>

        <aside class="card sticky">
            <span class="eyebrow">Next step</span>
            <h3 style="margin-top:8px">Delivery address</h3>
            <p class="small">Choose a saved address or enter a new one, then pay with KBZPay, AYA Pay or Visa.</p>
            <a class="btn btn-primary btn-block" href="{{ route('checkout.address') }}">Continue to delivery <span class="arrow" aria-hidden="true"></span></a>
            <a class="btn btn-ghost btn-block" href="{{ route('cart.index') }}" style="margin-top:10px">Edit cart</a>
            <button class="btn btn-ghost btn-block" type="button" onclick="window.print()" style="margin-top:10px">Print invoice</button>
        </aside>
    </div>
</section>
@endsection
