{{--
  Payment method choice (methods are managed in Admin → Payment methods), in two clear groups:
    Instant Online Payment        – online gateway (card + wallets), confirmed instantly
    Pay by Transfer & Upload Slip – KBZPay / WavePay / AYA Pay / bank QR or account, slip + reference ID, admin verifies
  $paymentMethods comes from a view composer; $amount (optional) is shown next to the QR.
--}}
@php
    $selected = (int) old('payment_method_id', $paymentMethods->first()?->payment_method_id);
    $groups = [
        ['online', 'Instant Online Payment', 'Instant', 'Pay on a secure page – confirmed right away.', $paymentMethods->reject->isManual()],
        ['manual', 'Pay by Transfer & Upload Slip', 'Slip Verification', 'Transfer yourself, upload the slip – we confirm after checking (usually within an hour).', $paymentMethods->filter->isManual()],
    ];
@endphp
@if ($paymentMethods->isEmpty())
    <div class="alert alert-warning" role="alert">Online payment is not available right now. Please contact us at {{ config('shop.phone') }}.</div>
@else
    <div class="pm-groups">
        @foreach ($groups as [$key, $title, $badge, $hint, $list])
            @continue($list->isEmpty())
            <fieldset class="pm-group pm-group-{{ $key }}">
                <legend class="pm-group-head">
                    <span class="pm-group-title">{{ $title }}</span>
                    <span class="pm-badge pm-badge-{{ $key }}">{{ $badge }}</span>
                </legend>
                <p class="pm-group-hint">{{ $hint }}</p>
                <div class="stack method-list">
                    @foreach ($list as $m)
                        <label class="choice method-choice">
                            <input type="radio" name="payment_method_id" value="{{ $m->payment_method_id }}" @checked($selected === (int) $m->payment_method_id) required>
                            <span class="tick" aria-hidden="true"></span>
                            <span class="row" style="flex-wrap:nowrap">
                                @if (! $m->isManual() && $m->hasQr())
                                    <span class="method-logo method-logo-img" aria-hidden="true"><img src="{{ $m->qrUrl() }}" alt="" loading="lazy"></span>
                                @else
                                    <span class="method-logo" aria-hidden="true">{{ $m->badge() }}</span>
                                @endif
                                <span><b style="color:var(--text)">{{ $m->name }}</b><br>
                                    <span class="xs muted">{{ $m->customerSubtitle() }}</span></span>
                            </span>
                            {{-- Shown while this method is selected --}}
                            <span class="method-detail">
                                @if ($m->isManual())
                                    <span class="qr-box">
                                        @if ($m->hasQr())
                                            <img src="{{ $m->qrUrl() }}" alt="{{ $m->name }} QR code for Peko Paw" loading="lazy">
                                        @endif
                                        <span class="qr-info">
                                            @isset($amount)<span class="xs muted">Amount to pay</span><b class="qr-amount">{{ ks($amount) }}</b>@endisset
                                            @if ($m->account_name)<span class="xs"><span class="muted">Account name</span><br><b>{{ $m->account_name }}</b></span>@endif
                                            @if ($m->account_number)<span class="xs"><span class="muted">{{ str_contains(strtolower($m->name), 'bank') ? 'Account number' : 'Phone number' }}</span><br><b>{{ $m->account_number }}</b></span>@endif
                                            <span class="xs muted">Next: upload your slip and reference ID. Status stays <b>Pending verification</b> until we approve it.</span>
                                        </span>
                                    </span>
                                @else
                                    <span class="xs muted">Next: choose Card or your wallet on the secure page. Your payment is confirmed instantly.</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
    @if (config('payments.driver') !== 'stripe')
        <p class="xs muted" style="margin:12px 0 0">Online payments use our <b>sandbox</b> gateway – no real money is moved.</p>
    @endif
@endif
