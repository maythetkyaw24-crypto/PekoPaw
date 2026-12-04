@extends('sandbox.pekopay._layout')
@section('title', 'Payment '.$checkout['status'])

@section('content')
@php
    $st = $checkout['status'];
    $amount = number_format((float) $checkout['amount']).' '.$checkout['currency'];
    [$icon, $cls, $title] = match ($st) {
        'paid' => ['✓', 'ok', 'Payment successful'],
        'failed' => ['✕', 'bad', 'Payment failed'],
        'cancelled' => ['!', 'warn', $checkout['message'] === 'Checkout expired' ? 'Payment page expired' : 'Payment cancelled'],
        default => ['…', 'warn', 'Payment pending'],
    };
    $returnUrl = $checkout['return_url'];
@endphp
<div class="card">
    <div class="head">
        <div class="gw-title"><div class="logo"><i>P</i> PekoPay</div><span class="gw-tag">Sandbox</span></div>
        <div class="gw-sub">Online Payment Gateway</div>
        <div class="merchant">{{ $checkout['merchant_name'] }} · Ref {{ $checkout['reference'] }}</div>
    </div>
    <div class="body">
        <div class="status">
            <span class="ic {{ $cls }}">{{ $icon }}</span>
            <h2 style="margin:0 0 4px">{{ $title }}</h2>
            <div style="font-size:22px;font-weight:800">{{ $amount }}</div>
            @if ($checkout['channel'])<div style="color:var(--muted);font-size:13px">via {{ $channels[$checkout['channel']] ?? $checkout['channel'] }}</div>@endif
            @if ($st !== 'paid' && $checkout['message'])<p style="color:var(--muted);font-size:13.5px;margin:8px 0 0">{{ $checkout['message'] }}</p>@endif
            <p id="pp-step" style="font-size:13px;color:var(--muted);margin:14px 0 0"><span class="spinner"></span>Notifying {{ $checkout['merchant_name'] }}…</p>
        </div>
        <a class="btn" id="pp-return" href="{{ $returnUrl }}">Return to {{ $checkout['merchant_name'] }}</a>

        <details class="dev">
            <summary>Developer view – signed webhook sent to the merchant</summary>
            <p>POST {{ $checkout['callback_url'] }}</p>
            <pre>{{ json_encode($webhook, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        </details>
    </div>
</div>
<script>
    // Simulates the gateway server calling the merchant's webhook (server-to-server, so no cookies are sent),
    // then sends the customer back. If this fails, the merchant's return page asks the gateway for the status itself.
    (function () {
        var step = document.getElementById('pp-step');
        var back = function () { location.href = @json($returnUrl); };
        fetch(@json($checkout['callback_url']), {
            method: 'POST', credentials: 'omit', keepalive: true,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(@json($webhook))
        }).then(function (r) {
            step.innerHTML = r.ok ? '✓ {{ $checkout['merchant_name'] }} notified. Returning you now…' : 'Returning you to {{ $checkout['merchant_name'] }}…';
        }).catch(function () {
            step.textContent = 'Returning you to {{ $checkout['merchant_name'] }}…';
        }).finally(function () { setTimeout(back, 1800); });
    })();
</script>
@endsection
