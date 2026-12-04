@extends('layouts.app')
@section('title', 'Delivery address')

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Cart', route('cart.index')], ['Order & invoice', route('checkout.invoice')], ['Delivery address']],
        'title' => 'Delivery <em>address</em>',
        'sub' => 'Select a saved address or input a new address to deliver to.',
        ] + \App\Support\Wizard::shop(3) + [
    ])
@endsection

@section('content')
@php($sub = $cart->subtotal())
<section class="section" style="padding-top:10px">
    <form method="POST" action="{{ route('checkout.address.save') }}" class="container layout-side" data-address-form>
        @csrf
        <div class="card">
            <h3>Saved addresses</h3>
            <div class="grid g2" style="gap:12px">
                @foreach ($addresses as $a)
                    <label class="choice">
                        <input type="radio" name="address_id" value="{{ $a->address_id }}" @checked($selected ? (int) $selected === (int) $a->address_id : $loop->first)>
                        <span class="tick" aria-hidden="true"></span>
                        <b style="color:var(--text)">{{ $a->recipient_name }}</b> @if ($a->is_default)<span class="badge badge-paid">Default</span>@endif<br>
                        <span class="small">{{ $a->phone }}<br>{{ $a->fullAddress() }}</span>
                    </label>
                @endforeach
                <label class="choice">
                    <input type="radio" name="address_id" value="new" @checked($addresses->isEmpty())>
                    <span class="tick" aria-hidden="true"></span>
                    <b style="color:var(--orange-text)">+ New address</b><br><span class="small">Deliver somewhere else</span>
                </label>
            </div>

            <div data-new-address @if ($addresses->isNotEmpty()) hidden @endif style="margin-top:22px;padding-top:20px;border-top:1px solid var(--line)">
                <h3 style="font-size:19px">New address</h3>
                <div class="form-grid">
                    <div class="field"><label for="recipient_name">Recipient name</label><input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}"></div>
                    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" type="tel" inputmode="numeric" maxlength="11" minlength="9" pattern="[0-9]{9,11}" title="9 to 11 digits, numbers only" data-digits></div>
                </div>
                <div class="field"><label for="street_address">Street address</label><input id="street_address" name="street_address" value="{{ old('street_address') }}" placeholder="No. / street / building"></div>
                <div class="form-grid">
                    <div class="field"><label for="township">Township</label><input id="township" name="township" value="{{ old('township') }}"></div>
                    <div class="field"><label for="city">City</label><input id="city" name="city" value="{{ old('city', 'Yangon') }}"></div>
                    <div class="field"><label for="postal_code">Postal code (optional)</label><input id="postal_code" name="postal_code" value="{{ old('postal_code') }}"></div>
                </div>
                <p class="xs muted" style="margin:0">The new address is saved to your profile.</p>
            </div>
        </div>

        <aside class="card sticky">
            <h3>Your order</h3>
            <div class="sum-row"><span>Items ({{ $cart->items->sum('quantity') }})</span><b>{{ ks($sub) }}</b></div>
            <div class="sum-row"><span>Delivery fee</span><b>{{ ks($deliveryFee) }}</b></div>
            <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b>{{ ks($sub + $deliveryFee) }}</b></div>
            <button class="btn btn-primary btn-block" type="submit">Continue to payment <span class="arrow" aria-hidden="true"></span></button>
            <a class="btn btn-ghost btn-block" href="{{ route('checkout.invoice') }}" style="margin-top:10px">Back</a>
        </aside>
    </form>
</section>
@endsection
