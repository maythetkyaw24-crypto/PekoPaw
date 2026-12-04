@extends('layouts.admin')
@section('title', 'Booking '.$booking->code())

@php
    // Same progress tracker as the order page (o-stepper): short label + icon per step.
    $steps = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'checked_in' => $booking->booking_type === 'hotel' ? 'Checked in' : 'Arrived', 'service_finished' => 'Service finished', 'completed' => 'Completed'];
    $stepIcons = ['pending' => 'wallet', 'confirmed' => 'inbox', 'checked_in' => 'pin', 'service_finished' => 'bell', 'completed' => 'card'];
    $UI = \App\Support\OrderUi::class;
    $keys = array_keys($steps);
    $pos = array_search($booking->booking_status, $keys);
    $pendingDeposit = $booking->payments->first(fn ($p) => $p->awaitingVerification());
    $balanceMethods = array_merge(['Cash'], \App\Models\PaymentMethod::active()->pluck('name')->all());
    $tokenChecked = session()->has('token_checked.'.$booking->booking_id);
@endphp

@section('content')
<div data-live="booking">
<div class="page-title">
    <h1>Booking {{ $booking->code() }}</h1>
    <div class="row">
        <span class="badge" style="background:var(--yellow-soft);color:var(--amber)">{{ strtoupper($booking->booking_type) }}</span>
        <span class="badge badge-{{ $booking->booking_status }}">{{ label($booking->booking_status) }}</span>
        <span class="badge badge-{{ $booking->token_status }}">Token {{ label($booking->token_status) }}</span>
    </div>
</div>

@if ($booking->booking_status === 'cancelled')
    <div class="alert alert-error">This booking was cancelled. The slot was released.</div>
@else
    <ol class="stepper o-stepper" aria-label="Booking progress">
        @foreach ($steps as $key => $text)
            @php $i = array_search($key, $keys, true); $cls = $pos === false ? '' : ($i < $pos ? 'done' : ($i === $pos ? 'now' : '')); @endphp
            <li class="{{ $cls }}" @if ($cls === 'now') aria-current="step" @endif>
                <span class="o-si">{!! $UI::icon($cls === 'done' ? 'check' : $stepIcons[$key], 18) !!}</span>
                <span>{{ $text }}</span>
            </li>
        @endforeach
    </ol>
@endif

<div class="grid grid-2" style="align-items:start">
    <div class="stack">
        {{-- ================= NEXT STEP (follows the Booking Management flowchart) ================= --}}
        @if ($booking->booking_status === 'pending')
            <div class="action-box stack">
                <h3 style="margin:0">Review booking, time slot &amp; 30% deposit</h3>
                <div class="row between"><span>Deposit needed (30%)</span><b>{{ ks($booking->depositAmount()) }}</b></div>
                @if ($booking->depositPaid())
                    <span class="badge badge-paid" style="align-self:flex-start">Deposit paid</span>
                @elseif ($pendingDeposit)
                    <div class="list-row">
                        <span style="flex:1">{{ ks($pendingDeposit->amount) }} · {{ $pendingDeposit->payment_method }} · Transaction ID <b>{{ $pendingDeposit->transaction_reference }}</b>
                            @if ($pendingDeposit->receipt_image)<br><a class="small" href="{{ route('pay.proof', $pendingDeposit) }}" target="_blank" rel="noopener">View screenshot</a>@endif</span>
                        <form method="POST" action="{{ route('admin.payments.approve', $pendingDeposit) }}">@csrf @method('PATCH')<button class="btn btn-yellow btn-sm" type="submit">Approve deposit</button></form>
                    </div>
                @else
                    <span class="badge badge-unpaid" style="align-self:flex-start">Customer has not paid the deposit yet</span>
                @endif

                <div class="row">
                    <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
                        @csrf
                        <button class="btn btn-coral" type="submit" @disabled(! $booking->depositPaid())>Confirm booking &amp; issue token</button>
                    </form>
                </div>
                @include('admin.bookings._cancel')
            </div>

        @elseif ($booking->booking_status === 'confirmed')
            <div class="action-box stack">
                <h3 style="margin:0">Customer arrives: check booking token</h3>
                @if (! $tokenChecked)
                    <form method="POST" action="{{ route('admin.bookings.check-token') }}" class="row">
                        @csrf
                        <label for="tok" class="sr-only">Token</label>
                        <input id="tok" name="token" placeholder="PP-XXXXXX" required style="max-width:240px">
                        <button class="btn btn-coral" type="submit">Check token</button>
                    </form>
                    <p class="small muted" style="margin:0">Invalid or wrong-day tokens are denied and the customer is notified.</p>
                @else
                    <span class="badge badge-paid" style="align-self:flex-start">Token valid</span>
                    <form method="POST" action="{{ route('admin.bookings.arrive', $booking) }}" class="stack">
                        @csrf
                        @if ($booking->booking_type === 'hotel')
                            <div class="field" style="margin:0">
                                <label for="room_id">Hotel stay: assign room ({{ $booking->roomType->name }})</label>
                                <select id="room_id" name="room_id" required>
                                    @forelse ($freeRooms as $room)
                                        <option value="{{ $room->room_id }}">{{ $room->room_number }} ({{ label($room->status) }})</option>
                                    @empty
                                        <option value="">No free room of this type</option>
                                    @endforelse
                                </select>
                            </div>
                            <button class="btn btn-coral" type="submit" style="align-self:flex-start">Assign room &amp; check in</button>
                        @else
                            <button class="btn btn-coral" type="submit" style="align-self:flex-start">Start spa service (grooming &amp; bath)</button>
                        @endif
                    </form>
                @endif
                @include('admin.bookings._cancel')
            </div>

        @elseif ($booking->booking_status === 'checked_in')
            <div class="action-box stack">
                <h3 style="margin:0">{{ $booking->booking_type === 'hotel' ? 'Pet is staying in room '.($booking->room->room_number ?? '—') : 'Spa service in progress' }}</h3>
                <form method="POST" action="{{ route('admin.bookings.finish', $booking) }}">
                    @csrf
                    <button class="btn btn-coral" type="submit">Service finished</button>
                </form>
            </div>

        @elseif ($booking->booking_status === 'service_finished')
            <div class="action-box stack">
                <h3 style="margin:0">Collect remaining bill (70%)</h3>
                <div class="row between" style="font-size:20px"><span>Balance</span><b>{{ ks($booking->balanceAmount()) }}</b></div>
                @php $due = $booking->balanceAmount(); @endphp
                <form method="POST" action="{{ route('admin.bookings.balance', $booking) }}" class="stack" data-balance-form data-due="{{ number_format($due, 2, '.', '') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field" style="margin:0">
                            <label for="amount_received">Amount received (Ks) <span class="req" aria-hidden="true">*</span></label>
                            <input id="amount_received" name="amount_received" type="number" inputmode="numeric" min="0" step="1" required
                                   value="{{ old('amount_received') }}" placeholder="{{ (int) $due }}" aria-describedby="amount-hint">
                            <small class="bal-hint" id="amount-hint" data-balance-hint>Must be exactly {{ ks($due) }}.</small>
                            @error('amount_received')<div class="error" role="alert">{{ $message }}</div>@enderror
                        </div>
                        <div class="field" style="margin:0">
                            <label for="payment_method">Paid with</label>
                            <select id="payment_method" name="payment_method">
                                @foreach ($balanceMethods as $m)<option value="{{ $m }}" @selected(old('payment_method') === $m)>{{ $m }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="field" style="margin:0"><label for="ref">Reference / receipt no. (optional)</label><input id="ref" name="transaction_reference" value="{{ old('transaction_reference') }}" placeholder="e.g. receipt number – not the amount"></div>
                    <button class="btn btn-coral" type="submit" style="align-self:flex-start" data-balance-submit disabled>Balance paid – complete booking</button>
                </form>
                <script>
                // The button unlocks only when the amount typed equals the remaining balance (the server checks again).
                (function () {
                    var f = document.querySelector('[data-balance-form]'); if (!f) return;
                    var due = parseFloat(f.dataset.due), input = f.querySelector('#amount_received');
                    var hint = f.querySelector('[data-balance-hint]'), btn = f.querySelector('[data-balance-submit]');
                    var fmt = function (n) { return Math.round(n).toLocaleString('en-US') + ' Ks'; };
                    function check() {
                        var raw = input.value.trim(), v = parseFloat(raw), ok = raw !== '' && Math.abs(v - due) < 0.01;
                        btn.disabled = !ok;
                        hint.classList.toggle('is-ok', ok);
                        hint.classList.toggle('is-bad', raw !== '' && !ok);
                        hint.textContent = raw === '' ? 'Must be exactly ' + fmt(due) + '.'
                            : ok ? '✓ Matches the remaining balance.'
                            : (v < due ? 'Short by ' + fmt(due - v) : 'Over by ' + fmt(v - due)) + ' – must be exactly ' + fmt(due) + '.';
                    }
                    input.addEventListener('input', check); check();
                })();
                </script>
            </div>

        @elseif ($booking->booking_status === 'completed')
            <div class="card"><b>Completed.</b> <span class="muted">Payment saved and token marked as used.</span></div>
        @endif

        <div class="card">
            <h3>{{ $booking->title() }}</h3>
            <p style="margin:0">{{ $booking->serviceDateLabel() }}<br>
                Token: <b>{{ $booking->token }}</b>
                @if ($booking->room)<br>Room: <b>{{ $booking->room->room_number }}</b>@endif
                @if ($booking->handler)<br>Handled by: {{ $booking->handler->name }}@endif</p>
            @if ($booking->customer_note)<p class="small" style="margin:10px 0 0"><b>Customer note:</b> {{ $booking->customer_note }}</p>@endif
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h3>Pet (view only)</h3>
            <p style="margin:0"><a href="{{ route('admin.users.pet', [$booking->user, $booking->pet]) }}"><b>{{ $booking->pet->name }}</b></a> · {{ $booking->pet->animalCategory->name }} · {{ $booking->pet->breed ?? 'Unknown breed' }} · {{ label($booking->pet->gender) }}
                @if ($booking->pet->sizeLabel()) · {{ $booking->pet->sizeLabel(true) }} @endif @if ($booking->pet->ageLabel()) · {{ $booking->pet->ageLabel() }} @endif</p>
            @if ($booking->pet->medical_notes)<p class="small" style="margin:8px 0 0"><b>Medical notes:</b> {{ $booking->pet->medical_notes }}</p>@endif
            <p class="small" style="margin:8px 0 0">Owner: <a href="{{ route('admin.users.show', $booking->user) }}">{{ $booking->user->name }}</a> · {{ $booking->user->phone }}</p>
        </div>

        @php
            $cancelled = $booking->booking_status === 'cancelled';
            $received = $booking->receivedAmount();
            $refundedTotal = $booking->refundedAmount();
        @endphp
        <div class="card stack bk-pay">
            <h3>Payments</h3>
            <div class="bk-pay-sum">
                <div class="row between"><span>Booking total</span><b>{{ ks($booking->total_amount) }}</b></div>
                @if ($refundedTotal > 0)
                    <div class="row between"><span>Received</span><b>{{ ks($received) }}</b></div>
                    <div class="row between bk-pay-refund"><span>Refunded</span><b>− {{ ks($refundedTotal) }}</b></div>
                @endif
                <div class="row between"><span>{{ $refundedTotal > 0 ? 'Net paid' : 'Paid' }}</span><b>{{ ks($booking->paidAmount()) }}</b></div>
                <div class="row between bk-pay-balance"><span>{{ $cancelled ? 'Balance due' : 'Balance due (pay at the counter)' }}</span><b>{{ ks($booking->balanceAmount()) }}</b></div>
                @if ($cancelled)
                    <p class="bk-pay-note">
                        Booking cancelled – nothing is due.
                        @if ($refundedTotal > 0) The deposit of {{ ks($refundedTotal) }} was refunded.
                        @elseif ($booking->paidAmount() > 0) The deposit of {{ ks($booking->paidAmount()) }} was kept (cancelled too late for a free refund).
                        @endif
                    </p>
                @endif
            </div>

            @if ($booking->payments->isNotEmpty())
                <p class="bk-pay-label">Payment attempts</p>
                @foreach ($booking->payments->sortBy('created_at') as $p)
                    @php($ref = $p->transaction_reference ?: $p->gateway_reference)
                    <div class="bk-pay-row">
                        <div class="bk-pay-main">
                            <b>{{ $p->payment_method }}</b>
                            <span class="bk-pay-meta">{{ $p->channelLabel() }}@if ($ref) · ref {{ $ref }}@endif · {{ $p->created_at->format('j M, g:i A') }}</span>
                            <span class="bk-pay-why">{{ $p->statusNote() }}</span>
                        </div>
                        <div class="bk-pay-amt">
                            <span class="{{ in_array($p->payment_status, ['failed', 'pending'], true) ? 'bk-pay-void' : '' }}">{{ ks($p->amount) }}</span>
                            <span class="badge badge-{{ $p->payment_status }}">{{ $p->awaitingVerification() ? 'To verify' : label($p->payment_status) }}</span>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <div class="card">
            <h3>Status history</h3>
            <ol class="timeline">
                @forelse ($booking->statusHistory as $h)
                    <li><b>{{ label($h->status) }}</b> <span class="small muted">{{ $h->changed_at->format('j M, g:i A') }} · {{ $h->changer->name ?? 'Customer / system' }}</span>
                        @if ($h->note)<br><span class="small">{{ $h->note }}</span>@endif</li>
                @empty
                    <li class="muted small">No history yet.</li>
                @endforelse
            </ol>
        </div>
    </div>
</div>
</div>
@endsection
