@extends('layouts.app')
@section('title', 'Payment')

@section('content')
@php
    $isOrder = (bool) $payment->order_id;
    $ref = $isOrder ? 'Order '.$payment->order->code() : 'Booking '.$payment->booking->code().' · 30% deposit';
    $code = $isOrder ? $payment->order->code() : $payment->booking->code();
    $method = $payment->method;                                   // live method (null if it was deleted)
    $manual = $method ? $method->isManual() : false;
    $isBank = $method && str_contains(strtolower($method->name), 'bank');
@endphp
<section class="section" style="padding-top:0">
    <div class="container">
        @if ($manual)
            {{-- ============ Scan QR / transfer → submit the transaction ID → admin verifies ============ --}}
            <div class="gateway" role="region" aria-label="Pay with {{ $payment->payment_method }}" style="max-width:820px">
                <div class="gateway-head"><b>Pay with {{ $payment->payment_method }}</b><span>{{ $ref }}</span></div>
                <div class="gateway-body">
                    @if ($payment->submitted_at)
                        <div class="status-card center">
                            <b style="color:var(--text)">Payment details received – waiting for verification</b>
                            <p class="small" style="margin:6px 0 0">Ref {{ $payment->transaction_reference }} · sent {{ $payment->submitted_at->diffForHumans() }}. We will notify you when it is checked.</p>
                        </div>
                    @else
                        <div class="pay-qr">
                            <div>
                                @if ($method->hasQr())
                                    <img src="{{ $method->qrUrl() }}" alt="{{ $method->name }} QR code – pay Peko Paw">
                                    <p class="xs muted center" style="margin:8px 0 0">Scan with your {{ $isBank ? 'banking' : $method->name }} app, or transfer to the account shown</p>
                                @else
                                    <div class="status-card"><b>No QR code</b><p class="xs" style="margin:4px 0 0">Transfer to the account shown.</p></div>
                                @endif
                            </div>
                            <div class="stack" style="gap:14px">
                                <div><span class="label" style="color:var(--muted);margin:0">Amount to pay</span>
                                    <div class="amount" style="text-align:left">{{ ks($payment->amount) }}</div>
                                    <span class="xs muted">Write <b>{{ $code }}</b> in the payment note.</span></div>
                                @if ($method->account_name || $method->account_number)
                                    <div class="meta" style="grid-template-columns:1fr 1fr">
                                        @if ($method->account_name)<div><span>Account name</span><b>{{ $method->account_name }}</b></div>@endif
                                        @if ($method->account_number)<div><span>{{ $isBank ? 'Account number' : 'Phone number' }}</span><b>{{ $method->account_number }}</b></div>@endif
                                    </div>
                                @endif
                                @if ($method->instructionLines())
                                    <ol class="qr-steps">@foreach ($method->instructionLines() as $line)<li>{{ $line }}</li>@endforeach</ol>
                                @endif
                            </div>
                        </div>

                        <hr style="border:0;border-top:1px solid var(--line);margin:22px 0">
                        <form method="POST" action="{{ route('pay.submit', $payment) }}" enctype="multipart/form-data" class="stack pay-proof" style="gap:4px" data-pay-proof novalidate>
                            @csrf
                            <h3 style="margin:0 0 4px">After paying, send us your slip</h3>
                            <p class="small muted" style="margin:0 0 12px">Both the <b>Slip ID</b> and a <b>photo of the payment slip</b> are needed before you can continue.</p>
                            <div class="field">
                                <label for="transaction_reference">Slip ID / Transaction ID <span class="req" aria-hidden="true">*</span></label>
                                <input id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" required minlength="4" maxlength="60"
 placeholder="e.g. 0123 4567 8910 1112" autocomplete="off" aria-describedby="slip-hint">
                                <small class="pf-hint" id="slip-hint">The transaction / reference number shown in your {{ $isBank ? 'banking' : $payment->payment_method }} app or on your slip after paying.</small>
                                @error('transaction_reference')<div class="error">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <span class="label">Payment slip image <span class="req" aria-hidden="true">*</span></span>
                                <label class="slip-drop" for="receipt" data-slip-drop>
                                    <input id="receipt" type="file" name="receipt" accept="image/png,image/jpeg,image/webp" required class="sr-only" aria-describedby="receipt-hint">
                                    <img alt="Preview of your payment slip" data-slip-preview hidden>
                                    <span class="slip-empty" data-slip-empty>
                                        <svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="9" r="1.8"/><path d="m21 15-5-5L5 21"/></svg>
                                        <b>Tap to upload the screenshot of your payment</b>
                                        <small>PNG, JPG or WEBP · up to 4 MB</small>
                                    </span>
                                    <span class="slip-name" data-slip-name hidden></span>
                                </label>
                                <small class="pf-hint" id="receipt-hint">Our team checks the slip against the Slip ID.</small>
                                @error('receipt')<div class="error">{{ $message }}</div>@enderror
                                <div class="error" data-slip-error hidden></div>
                            </div>
                            <button class="btn btn-primary btn-block" type="submit" data-slip-submit disabled>I have paid {{ ks($payment->amount) }} – send slip <span class="arrow" aria-hidden="true"></span></button>
                            <small class="xs muted center" data-slip-need>Enter the Slip ID and upload the slip image to continue.</small>
                        </form>
                        <script>
                        // v3: the "I have paid" button stays locked until a Slip ID and a slip image are both given.
                        (function () {
                            var f = document.querySelector('[data-pay-proof]'); if (!f) return;
                            var id = f.querySelector('#transaction_reference'), file = f.querySelector('#receipt');
                            var btn = f.querySelector('[data-slip-submit]'), need = f.querySelector('[data-slip-need]');
                            var prev = f.querySelector('[data-slip-preview]'), empty = f.querySelector('[data-slip-empty]');
                            var name = f.querySelector('[data-slip-name]'), err = f.querySelector('[data-slip-error]');
                            var drop = f.querySelector('[data-slip-drop]');
                            var re = /^[A-Za-z0-9\-\s\/#]{4,60}$/;
                            function fileOk() {
                                var x = file.files && file.files[0];
                                if (!x) return false;
                                if (!/^image\/(png|jpe?g|webp)$/.test(x.type)) { err.textContent = 'The slip must be an image (PNG, JPG or WEBP).'; err.hidden = false; return false; }
                                if (x.size > 4 * 1024 * 1024) { err.textContent = 'The slip image may be at most 4 MB.'; err.hidden = false; return false; }
                                err.hidden = true; return true;
                            }
                            function check() {
                                var ok = re.test(id.value.trim()) && fileOk();
                                btn.disabled = !ok; need.hidden = ok;
                            }
                            file.addEventListener('change', function () {
                                var x = file.files && file.files[0];
                                if (x && /^image\//.test(x.type)) {
                                    prev.src = URL.createObjectURL(x); prev.hidden = false; empty.hidden = true;
                                    name.textContent = x.name + ' · ' + Math.round(x.size / 1024) + ' KB – tap to change'; name.hidden = false;
                                    drop.classList.add('has-file');
                                }
                                check();
                            });
                            ['dragover', 'dragenter'].forEach(function (e) { drop.addEventListener(e, function (ev) { ev.preventDefault(); drop.classList.add('drag'); }); });
                            ['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('drag'); }); });
                            drop.addEventListener('drop', function (ev) { ev.preventDefault(); if (ev.dataTransfer.files.length) { file.files = ev.dataTransfer.files; file.dispatchEvent(new Event('change')); } });
                            id.addEventListener('input', check);
                            f.addEventListener('submit', function (ev) { check(); if (btn.disabled) { ev.preventDefault(); (re.test(id.value.trim()) ? drop : id).focus(); } });
                            check();
                        })();
                        </script>
                        <form method="POST" action="{{ route('pay.result', $payment) }}" class="center" style="margin-top:12px">
                            @csrf <input type="hidden" name="outcome" value="cancel">
                            <button class="link" type="submit">Choose another payment method</button>
                        </form>
                        <p class="xs muted center" style="margin:12px 0 0">Our team checks QR / transfer payments, usually within an hour (open daily 8 AM – 8 PM).</p>
                    @endif
                </div>
            </div>
        @else
            {{-- ============ Online card gateway (mock) ============ --}}
            <div class="gateway" role="region" aria-label="Secure payment gateway">
                <div class="gateway-head"><b>Secure Payment Gateway</b><span>TEST MODE · MOCK</span></div>
                <div class="gateway-body">
                    <div class="row between">
                        <div><span class="label" style="margin:0">Merchant</span><b style="color:var(--text)">Peko Paw – Pet Care &amp; Pet Hotel</b></div>
                        <span class="method-logo" aria-hidden="true">{{ $method?->badge() ?? strtoupper(mb_substr($payment->payment_method, 0, 4)) }}</span>
                    </div>
                    <div class="center" style="margin-top:22px">
                        <span class="label" style="color:var(--muted)">Amount to pay</span>
                        <div class="amount">{{ ks($payment->amount) }}</div>
                        <span class="xs muted">{{ $ref }} · Method: {{ $payment->payment_method }}</span>
                    </div>
                    <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
                    <div class="center">
                        <div class="spinner" aria-hidden="true"></div>
                        <b style="color:var(--text)">Waiting for confirmation</b>
                        <p class="xs muted" style="margin:4px 0 0">Confirm the payment with your bank (3-D Secure). Do not close this page.</p>
                    </div>
                    <div class="mock">
                        <span class="label">Mock controls (testing only)</span>
                        <div class="row" style="flex-wrap:nowrap">
                            <form method="POST" action="{{ route('pay.result', $payment) }}" style="flex:1">
                                @csrf <input type="hidden" name="outcome" value="success">
                                <button class="btn btn-primary btn-block" type="submit">Simulate success</button>
                            </form>
                            <form method="POST" action="{{ route('pay.result', $payment) }}" style="flex:1">
                                @csrf <input type="hidden" name="outcome" value="failure">
                                <button class="btn btn-danger btn-block" type="submit">Simulate failure</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('pay.result', $payment) }}" class="center" style="margin-top:10px">
                            @csrf <input type="hidden" name="outcome" value="cancel">
                            <button class="link link-danger" type="submit">Cancel and go back</button>
                        </form>
                    </div>
                    <p class="xs muted center" style="margin:14px 0 0">Simulated gateway for development. No real money is moved.</p>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
