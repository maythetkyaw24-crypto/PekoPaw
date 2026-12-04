@extends('layouts.admin')
@section('title', 'Payment methods')

@section('content')
@php
    $enabled = $methods->where('is_active', true)->count();
    $needsQr = $methods->filter(fn ($m) => $m->is_active && $m->isManual() && ! $m->hasQr())->count();
    $totalPayments = $methods->sum('payments_count');
    $totalPaid = $methods->sum('paid_count');
    $onlineActive = $methods->filter(fn ($m) => $m->is_active && ! $m->isManual())->count();
    $isStripe = $gateway['driver'] === 'stripe';
    $stripeReady = $isStripe && $gateway['key_set'] && $gateway['webhook_set'];
    $manualActive = $methods->filter(fn ($m) => $m->is_active && $m->isManual())->count();
@endphp

<div class="pmx-head">
    <div>
        <h1>Payment methods</h1>
    </div>
    <a href="#new-method" class="btn btn-coral" data-focus="new-name">+ Add method</a>
</div>

@if ($onlineActive > 1)
    <p class="pmx-gw-warn" style="margin:0 0 16px">
        {{ $onlineActive }} instant online methods are enabled, but they all open the same gateway page. Keep <b>one</b> to avoid duplicate options at checkout.
    </p>
@endif

<div class="pmx-stats">
    <div class="pmx-stat"><span>Enabled</span><b>{{ $enabled }}<small> / {{ $methods->count() }}</small></b></div>
    <div class="pmx-stat"><span>Payments received</span><b>{{ number_format($totalPayments) }}</b></div>
    <div class="pmx-stat"><span>Paid successfully</span><b>{{ number_format($totalPaid) }}</b></div>
    <div class="pmx-stat {{ $needsQr ? 'is-warn' : '' }}"><span>Missing QR code</span><b>{{ $needsQr }}</b></div>
</div>

@if ($isStripe)
    <section class="pmx-gw {{ $stripeReady ? 'is-ok' : 'is-bad' }}" aria-label="Stripe connection">
        <span class="pmx-gw-logo" aria-hidden="true">S</span>
        <div class="pmx-gw-body">
            <div class="pmx-gw-top">
                <b>Stripe card payments</b>
                <span class="pmx-gw-pill {{ $stripeReady ? 'ok' : 'bad' }}">{{ $stripeReady ? 'Connected' : 'Not ready' }}</span>
                @if ($gateway['key_set'])<span class="pmx-gw-pill {{ $gateway['live'] ? 'live' : 'test' }}">{{ $gateway['live'] ? 'LIVE mode – real money' : 'Test mode – no real money' }}</span>@endif
            </div>
            <ul class="pmx-gw-checks">
                <li class="{{ $gateway['key_set'] ? 'ok' : 'bad' }}">Secret key {{ $gateway['key_set'] ? 'set' : 'missing – add STRIPE_SECRET to .env' }}</li>
                <li class="{{ $gateway['webhook_set'] ? 'ok' : 'bad' }}">Webhook secret {{ $gateway['webhook_set'] ? 'set' : 'missing – add STRIPE_WEBHOOK_SECRET to .env' }}</li>
                <li class="{{ $onlineActive ? 'ok' : 'bad' }}">{{ $onlineActive ? $onlineActive.' card method enabled' : 'No card method enabled – customers cannot pay by card' }}</li>
                <li class="ok">Currency {{ $gateway['currency'] }}</li>
            </ul>
            <p class="pmx-gw-hint">Webhook URL for the Stripe Dashboard: <code>{{ $gateway['webhook_url'] }}</code>
                · <a href="https://dashboard.stripe.com{{ $gateway['live'] ? '' : '/test' }}/payments" target="_blank" rel="noopener noreferrer">Open Stripe Dashboard ↗</a></p>
            @if ($onlineActive > 1)
                <p class="pmx-gw-warn">{{ $onlineActive }} card methods are enabled, but they all go to the same Stripe checkout. Keep one to avoid confusing customers.</p>
            @endif
        </div>
    </section>
@endif

<div class="pmx-layout">
    <div class="pmx-list">
        @php
            $sections = [
                ['online', 'Instant Online Payment', 'Instant', 'Paid on the gateway page (card, KBZPay, WavePay, AYA Pay) and marked paid automatically.', $methods->filter(fn ($x) => $x->is_active && ! $x->isManual())],
                ['manual', 'Pay by Transfer & Upload Slip', 'Slip Verification', 'Customer transfers, uploads a slip + reference ID, and waits for your approval in Payments.', $methods->filter(fn ($x) => $x->is_active && $x->isManual())],
            ];
            $disabled = $methods->where('is_active', false);
        @endphp
        @if ($methods->isEmpty())
            <div class="pmx-empty">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                <b>No payment methods yet</b>
                <span>Add one so customers can pay.</span>
            </div>
        @endif
        @foreach ($sections as [$key, $title, $badge, $hint, $list])
            <section class="pmx-sec pmx-sec-{{ $key }}" aria-labelledby="sec-{{ $key }}">
                <header class="pmx-sec-head">
                    <div>
                        <h2 id="sec-{{ $key }}">{{ $title }} <span class="pm-badge pm-badge-{{ $key }}">{{ $badge }}</span></h2>
                        <p>{{ $hint }}</p>
                    </div>
                    <span class="pmx-sec-count">{{ $list->count() }} enabled</span>
                </header>
                @forelse ($list as $m)
                    @include('admin.payment-methods._card', ['m' => $m])
                @empty
                    <p class="pmx-sec-empty">No {{ $key === 'online' ? 'instant online' : 'slip' }} method enabled.</p>
                @endforelse
            </section>
        @endforeach
        @if ($disabled->isNotEmpty())
            <details class="pmx-sec pmx-sec-off">
                <summary class="pmx-sec-head">
                    <div><h2>Disabled <span class="pm-badge pm-badge-off">Hidden from customers</span></h2>
                        <p>Kept for past payments. Switch one on to show it at checkout again.</p></div>
                    <span class="pmx-sec-count">{{ $disabled->count() }}</span>
                </summary>
                @foreach ($disabled as $m)
                    @include('admin.payment-methods._card', ['m' => $m])
                @endforeach
            </details>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.payment-methods.store') }}" enctype="multipart/form-data" class="pmx-panel" id="new-method">
        @csrf
        <h2>Add payment method</h2>
        @if ($errors->any() && ! old('_edit'))
            <div class="pmx-errors">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif
        @include('admin.payment-methods._fields', ['m' => null, 'px' => 'new'])
        <label class="pmf-toggle pmf-toggle-block"><input type="checkbox" name="is_active" value="1" checked><span class="pmf-track" aria-hidden="true"></span> Show to customers</label>
        <button class="btn btn-coral btn-block" type="submit">Add payment method</button>
    </form>
</div>

<script>
(function () {
    // Show account / QR fields only for QR-transfer methods; card (Stripe) methods do not need them.
    function syncType(select) {
        var form = select.closest('form'), online = select.value === 'online';
        form.querySelectorAll('[data-manual-only]').forEach(function (el) { el.hidden = online; });
        form.querySelectorAll('[data-online-only]').forEach(function (el) { el.hidden = !online; });
    }
    document.addEventListener('change', function (e) {
        if (e.target.matches('[data-method-type]')) syncType(e.target);
    });

    document.addEventListener('change', function (e) {
        var input = e.target.closest('[data-qr-input]');
        if (!input || !input.files || !input.files[0]) return;
        var img = document.getElementById(input.getAttribute('data-qr-input'));
        img.src = URL.createObjectURL(input.files[0]); img.hidden = false; img.alt = 'New image preview';
        var box = input.closest('.pmx-file');
        if (box) {
            var icon = box.querySelector('[data-empty-icon]'); if (icon) icon.hidden = true;
            box.classList.add('has-file');
            box.querySelector('[data-file-name]').textContent = input.files[0].name;
            box.querySelector('.pmx-file-btn').textContent = 'Change';
        }
    });

    document.addEventListener('click', function (e) {
        var open = e.target.closest('[data-open]');
        if (open) { var d = document.getElementById(open.getAttribute('data-open')); if (d && d.showModal) d.showModal(); return; }
        var close = e.target.closest('[data-close]');
        if (close) { close.closest('dialog').close(); return; }
        if (e.target.tagName === 'DIALOG') { e.target.close(); return; }
        var copy = e.target.closest('[data-copy]');
        if (copy && navigator.clipboard) {
            navigator.clipboard.writeText(copy.getAttribute('data-copy')).then(function () {
                copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy'; }, 1400);
            });
            return;
        }
        var focus = e.target.closest('[data-focus]');
        if (focus) { setTimeout(function () { var f = document.getElementById(focus.getAttribute('data-focus') + ''); if (f) f.focus({ preventScroll: true }); }, 300); }
    });

    var auto = document.querySelector('dialog[data-autoopen]');
    if (auto && auto.showModal) auto.showModal();
})();
</script>
@endsection
