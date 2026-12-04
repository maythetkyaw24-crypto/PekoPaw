@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
<div class="page-title">
    <div>
        <h1>Payments</h1>
        <p class="small muted" style="margin:4px 0 0"><span class="pm-badge pm-badge-online">Instant</span> online payments ({{ $gatewayName }}) are marked paid automatically. <span class="pm-badge pm-badge-manual">Slip Verification</span> transfers (KBZPay, WavePay, AYA Pay, bank) wait in “To verify” – check the slip, then approve or reject.</p>
    </div>
    <a class="btn btn-light btn-sm" href="{{ route('admin.payment-methods.index') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>
        Payment methods
    </a>
</div>

<div class="pay-stats">
    <div class="pay-stat pay-stat-warn">
        <span class="pay-stat-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
        <div><span>Waiting to verify</span><b>{{ $toVerify }}</b></div>
    </div>
    <div class="pay-stat pay-stat-ok">
        <span class="pay-stat-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg></span>
        <div><span>Total received</span><b>{{ ks($totalPaid) }}</b><small class="pay-split">Instant {{ ks($paidOnline) }} · Slip {{ ks($paidManual) }}</small></div>
    </div>
    @if ($refundedStripe > 0 || config('payments.driver') === 'stripe')
    <div class="pay-stat pay-stat-stripe">
        <span class="pay-stat-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg></span>
        <div><span>Refunded via Stripe</span><b>{{ ks($refundedStripe) }}</b></div>
    </div>
    @endif
</div>

<div data-live="payments-list">
<nav class="tabs" aria-label="Filter by status">
    @foreach (['verify' => 'To verify ('.$toVerify.')', 'pending' => 'Started, not finished', 'paid' => 'Paid', 'failed' => 'Failed / rejected', 'refunded' => 'Refunded', 'all' => 'All'] as $key => $text)
        <a href="{{ route('admin.payments.index', ['status' => $key, 'channel' => $channel !== 'all' ? $channel : null]) }}" class="{{ $status === $key ? 'active' : '' }}">{{ $text }}</a>
    @endforeach
</nav>
<nav class="pay-channels" aria-label="Filter by how the customer paid">
    @foreach (['all' => 'All', 'online' => 'Instant online', 'manual' => 'Slip verification'] as $key => $text)
        <a href="{{ route('admin.payments.index', ['status' => $status, 'channel' => $key !== 'all' ? $key : null]) }}" class="{{ $channel === $key ? 'active' : '' }}" @if ($channel === $key) aria-current="page" @endif>{{ $text }}</a>
    @endforeach
</nav>

<div class="stack">
    @forelse ($payments as $p)
        @php
            $customer = $p->order?->user ?? $p->booking?->user;
            $caption = $p->payment_method.' · '.ks($p->amount).' · ref '.($p->transaction_reference ?? '—').' · '.$p->purpose().($customer ? ' · '.$customer->name : '');
        @endphp
        <div class="card pay-row" id="payment-{{ $p->payment_id }}">
            @if ($p->receipt_image)
                <a class="proof-thumb" href="{{ route('pay.proof', $p) }}" data-lightbox data-caption="{{ $caption }}"
                   @if ($p->awaitingVerification()) data-approve="approve-{{ $p->payment_id }}" data-reject="reject-{{ $p->payment_id }}" @endif
                   aria-label="Enlarge payment screenshot for {{ $p->purpose() }}">
                    <img src="{{ route('pay.proof', $p) }}" alt="Payment screenshot for {{ $p->purpose() }}" loading="lazy" decoding="async">
                    <span class="proof-zoom" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/></svg>
                        Click to enlarge</span>
                </a>
            @else
                <span class="proof-thumb proof-none {{ $p->isStripe() ? 'proof-stripe' : '' }}"><b>{{ $p->isStripe() ? 'Stripe' : $p->payment_method }}</b><small>{{ $p->isStripe() ? 'Card – confirmed by Stripe' : ($p->gateway_reference || $p->method?->type === 'online' ? 'Online – confirmed by gateway' : 'Slip not uploaded yet') }}</small></span>
            @endif

            <div class="pay-info">
                <div class="pay-top">
                    <b class="pay-amount">{{ ks($p->amount) }}</b> <span class="pay-method">{{ $p->payment_method }}</span>
                    <span class="pm-badge {{ $p->isInstant() ? 'pm-badge-online' : 'pm-badge-manual' }}">{{ $p->channelLabel() }}</span>
                    @if ($p->awaitingVerification())<span class="badge badge-pending">To verify</span>@else<span class="badge badge-{{ $p->payment_status }}">{{ $p->payment_status === 'pending' ? ($p->isStripe() ? 'On Stripe page' : 'Not sent yet') : label($p->payment_status) }}</span>@endif
                </div>
                <dl class="kv">
                    <dt>For</dt><dd>@if ($p->order)<a href="{{ route('admin.orders.show', $p->order) }}">{{ $p->purpose() }}</a>@elseif ($p->booking)<a href="{{ route('admin.bookings.show', $p->booking) }}">{{ $p->purpose() }}</a> <span class="muted">(30% deposit)</span>@endif</dd>
                    <dt>Customer</dt><dd>{{ $customer?->name ?? '—' }}@if ($customer?->phone) · {{ $customer->phone }}@endif</dd>
                    @if ($p->isStripe())
                        <dt>Stripe ref</dt><dd><b class="pay-mono">{{ $p->stripeIntent() ?? $p->gateway_reference }}</b> <a class="pay-ext" href="{{ $p->stripeDashboardUrl() }}" target="_blank" rel="noopener noreferrer">View in Stripe ↗</a></dd>
                        @if (! empty($p->gateway_payload['refund']))
                            <dt>Refund</dt><dd>{{ $p->gateway_payload['refund']['id'] ?? ($p->gateway_payload['refund']['note'] ?? 'Refunded') }} · {{ label($p->gateway_payload['refund']['status'] ?? 'succeeded') }}@if (! empty($p->gateway_payload['refund']['at'])) · {{ \Illuminate\Support\Carbon::parse($p->gateway_payload['refund']['at'])->format('j M Y, g:i A') }}@endif</dd>
                        @endif
                    @else
                        <dt>Transaction ID</dt><dd><b>{{ $p->transaction_reference ?? '—' }}</b></dd>
                        @if ($p->payment_status === 'refunded')
                            <dt>Refund</dt><dd class="muted">Send the money back by hand ({{ $p->payment_method }})</dd>
                        @endif
                    @endif
                    <dt>{{ $p->submitted_at ? 'Sent' : 'Started' }}</dt><dd>{{ ($p->submitted_at ?? $p->created_at)->format('j M Y, g:i A') }}</dd>
                    @if ($p->method?->account_number)<dt>Paid to</dt><dd>{{ $p->method->account_name }} · {{ $p->method->account_number }}</dd>@endif
                </dl>
            </div>

            @if ($p->awaitingVerification())
                <div class="pay-actions">
                    <form method="POST" action="{{ route('admin.payments.approve', $p) }}" id="approve-{{ $p->payment_id }}">@csrf @method('PATCH')
                        <button class="btn btn-coral btn-sm btn-block" type="submit">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                            Money received – approve</button></form>
                    <form method="POST" action="{{ route('admin.payments.reject', $p) }}" id="reject-{{ $p->payment_id }}" data-confirm="Reject this payment? The customer will be asked to pay again." class="pay-reject">
                        @csrf @method('PATCH')
                        <label class="sr-only" for="reason-{{ $p->payment_id }}">Reason</label>
                        <input id="reason-{{ $p->payment_id }}" name="reason" placeholder="Reason (optional)" maxlength="200">
                        <button class="btn btn-light btn-sm" type="submit">Reject</button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="card pay-empty">
            <span class="o-ic tone-green"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg></span>
            <b>{{ $status === 'verify' ? 'All caught up!' : 'No payments here.' }}</b>
            <span class="muted small">{{ $status === 'verify' ? 'Nothing to verify. New slips (KBZPay, WavePay, AYA Pay, bank) appear here automatically.' : 'Try another tab above.' }}</span>
        </div>
    @endforelse
</div>
{{ $payments->links() }}
</div>
@endsection
