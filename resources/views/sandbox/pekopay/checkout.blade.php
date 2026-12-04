@extends('sandbox.pekopay._layout')
@section('title', 'Online Payment Gateway (Sandbox) – Pay '.$checkout['merchant_name'])

@section('content')
@php
    $selected = old('channel', 'card');
    $secondsLeft = max(0, $checkout['expires_at'] - now()->timestamp);
    $amount = number_format((float) $checkout['amount']).' '.$checkout['currency'];
    $walletColors = ['kbzpay' => '#0050a0', 'wavepay' => '#ffd400', 'ayapay' => '#c8102e'];
@endphp
<div class="card">
    <div class="head">
        <div class="gw-title"><div class="logo"><i>P</i> PekoPay</div><span class="gw-tag">Sandbox</span></div>
        <div class="gw-sub">Online Payment Gateway · Card, KBZPay, WavePay &amp; AYA Pay</div>
        <div class="merchant">Pay to <b>{{ $checkout['merchant_name'] }}</b></div>
        <div class="amount">{{ $amount }}</div>
        <div class="desc">{{ $checkout['description'] }}</div>
    </div>
    <div class="body">
        <div class="meta">
            <span>Ref {{ $checkout['reference'] }}</span>
            <span>Expires in <b id="pp-timer" data-seconds="{{ $secondsLeft }}">{{ gmdate('i:s', $secondsLeft) }}</b></span>
        </div>

        @if (session('pp_error'))<div class="err" role="alert">{{ session('pp_error') }}</div>@endif
        @if ($errors->any())<div class="err" role="alert">{{ $errors->first() }}</div>@endif

        @foreach ($channels as $key => $label)
            <input type="radio" name="tab" id="t-{{ $key }}" class="sr" @checked($selected === $key)>
        @endforeach
        <div class="tabs" role="tablist">
            <label for="t-card"><b>💳</b>Card</label>
            <label for="t-kbzpay"><b>🔵</b>KBZPay</label>
            <label for="t-wavepay"><b>🟡</b>WavePay</label>
            <label for="t-ayapay"><b>🔴</b>AYA Pay</label>
        </div>

        {{-- Card --}}
        <form class="panel p-card" method="POST" action="{{ route('sandbox.pekopay.pay', $checkout['reference']) }}" autocomplete="off">
            @csrf
            <input type="hidden" name="channel" value="card">
            <label class="f" for="card_number">Card number</label>
            <input class="in" id="card_number" name="card_number" inputmode="numeric" placeholder="4242 4242 4242 4242" maxlength="23" required>
            <div class="row2">
                <div><label class="f" for="card_expiry">Expiry (MM/YY)</label>
                    <input class="in" id="card_expiry" name="card_expiry" placeholder="12/30" maxlength="7" value="{{ old('card_expiry') }}" required></div>
                <div><label class="f" for="card_cvv">CVV</label>
                    <input class="in" id="card_cvv" name="card_cvv" inputmode="numeric" placeholder="123" maxlength="4" required></div>
            </div>
            <label class="f" for="card_name">Name on card</label>
            <input class="in" id="card_name" name="card_name" placeholder="AUNG AUNG" value="{{ old('card_name') }}">
            <button class="btn" type="submit">Pay {{ $amount }}</button>
        </form>

        {{-- Wallets --}}
        @foreach (['kbzpay', 'wavepay', 'ayapay'] as $w)
            <form class="panel p-{{ $w }}" method="POST" action="{{ route('sandbox.pekopay.pay', $checkout['reference']) }}" autocomplete="off">
                @csrf
                <input type="hidden" name="channel" value="{{ $w }}">
                <p class="wallet-note">Enter your <b style="color:{{ $walletColors[$w] === '#ffd400' ? '#9a7d00' : $walletColors[$w] }}">{{ $channels[$w] }}</b> phone number. We send an OTP to your {{ $channels[$w] }} app to confirm.</p>
                <label class="f" for="{{ $w }}_phone">{{ $channels[$w] }} phone number</label>
                <input class="in" id="{{ $w }}_phone" name="wallet_phone" inputmode="tel" placeholder="09 7xx xxx xxx" value="{{ old('channel') === $w ? old('wallet_phone') : '' }}" required>
                <label class="f" for="{{ $w }}_otp">OTP (6 digits)</label>
                <input class="in" id="{{ $w }}_otp" name="wallet_otp" inputmode="numeric" placeholder="••••••" maxlength="6" required>
                <button class="btn" type="submit">Confirm & pay {{ $amount }}</button>
            </form>
        @endforeach

        <form method="POST" action="{{ route('sandbox.pekopay.cancel', $checkout['reference']) }}">
            @csrf
            <button class="btn btn-ghost" type="submit">Cancel and return to {{ $checkout['merchant_name'] }}</button>
        </form>

        <div class="hint">
            <b>Sandbox test data</b><br>
            Card approved: <code>4242 4242 4242 4242</code> · any future expiry · any 3-digit CVV<br>
            Card declined: <code>4000 0000 0000 0002</code><br>
            Wallet: any 09… number · OTP <code>123456</code> = approved, <code>000000</code> = not enough balance
        </div>
    </div>
</div>
<script>
    (function () {
        var el = document.getElementById('pp-timer'); if (!el) return;
        var s = parseInt(el.dataset.seconds, 10);
        var t = setInterval(function () {
            s--; if (s <= 0) { clearInterval(t); location.reload(); return; }
            el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        }, 1000);
        var cn = document.getElementById('card_number');
        if (cn) cn.addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 '); });
    })();
</script>
@endsection
