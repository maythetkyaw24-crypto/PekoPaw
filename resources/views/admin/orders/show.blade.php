@extends('layouts.admin')
@section('title', 'Order '.$order->code())

@php
    $stage = $order->stage();
    $off = in_array($stage, ['cancelled', 'return_requested', 'returned'], true);
    $flow = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'ready_for_delivery' => 'Ready for delivery',
        'handed_over' => 'Handed over', 'delivered' => 'Delivered', 'completed' => 'Completed'];
    if (in_array($stage, ['return_requested', 'returned'], true)) {
        $flow = array_slice($flow, 0, 6, true) + ['return_requested' => 'Return requested', 'returned' => 'Returned'];
    }
    $keys = array_keys($flow);
    $pos = array_search($stage, $keys, true);
    $flowIcons = ['pending' => 'wallet', 'confirmed' => 'inbox', 'processing' => 'box', 'ready_for_delivery' => 'package-check',
        'handed_over' => 'truck', 'delivered' => 'home-check', 'completed' => 'check', 'return_requested' => 'undo', 'returned' => 'undo'];
    $UI = \App\Support\OrderUi::class;
    // v2.3 – what the system will do by itself next (Admin → Orders → Automation)
    $autoNext = [];
    if (in_array($stage, ['handed_over'], true) && $order->handed_over_at) {
        if ($settings['remind_receipt_days']) {
            $autoNext[] = ['bell', $order->receipt_reminded_at
                ? 'Receipt reminder sent to the customer '.$order->receipt_reminded_at->format('j M, g:i A').'.'
                : 'The customer is reminded to confirm receipt on '.$order->handed_over_at->copy()->addDays($settings['remind_receipt_days'])->format('j M').'.'];
        }
        if ($settings['auto_deliver_days']) {
            $autoNext[] = ['home-check', 'Marked delivered automatically on '.$order->handed_over_at->copy()->addDays($settings['auto_deliver_days'])->format('j M').' if the customer has not confirmed.'];
        }
    }
    if ($stage === 'delivered' && $order->delivered_at && $settings['auto_complete_days']) {
        $autoNext[] = ['check', 'Completes automatically on '.$order->delivered_at->copy()->addDays($settings['auto_complete_days'])->format('j M').' unless the customer asks for a return.'];
    }
    if ($order->order_status === 'pending' && $settings['auto_process_on_paid']) {
        $autoNext[] = ['box', 'Starts Packing automatically as soon as the payment is verified.'];
    }
@endphp

@section('content')
<div data-live="order-{{ $order->order_id }}">
<a class="o-back" href="{{ route('admin.orders.index') }}">{!! $UI::icon('chev', 16, 'flip') !!} All orders</a>
<div class="page-title">
    <h1>Order {{ $order->code() }}</h1>
    <div class="row">
        <span class="badge badge-{{ $order->payment_status }}">{!! $UI::icon('card', 13) !!} {{ label($order->payment_status) }}</span>
        {!! $UI::pill($order->order_status) !!}
    </div>
</div>

@if ($stage === 'cancelled')
    <div class="alert alert-warning">This order was cancelled. {{ $order->statusHistory->where('status', 'cancelled')->last()?->note }}</div>
@else
    <ol class="stepper o-stepper" aria-label="Order progress">
        @foreach ($flow as $key => $text)
            @php $i = array_search($key, $keys, true); $cls = $pos === false ? '' : ($i < $pos ? 'done' : ($i === $pos ? ($key === 'returned' ? 'off' : 'now') : '')); @endphp
            <li class="{{ $cls }}" @if ($cls === 'now') aria-current="step" @endif>
                <span class="o-si">{!! $UI::icon($cls === 'done' ? 'check' : ($flowIcons[$key] ?? 'box'), 18) !!}</span>
                <span>{{ $text }}</span>
            </li>
        @endforeach
    </ol>
@endif

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));align-items:start">
    <div class="stack" style="grid-column:span 2;min-width:0">
        {{-- Next step: one clear action; the workflow fills related fields and notifies the customer. --}}
        @if ($order->order_status === 'pending' && $order->payment_status !== 'paid')
            <div class="alert alert-warning">Waiting for payment. QR / transfer payments are checked in <a href="{{ route('admin.payments.index') }}">Payments</a> – approving one confirms the order automatically.</div>
        @endif

        @if ($autoNext)
            <div class="o-autonext">
                <b>{!! $UI::icon('bolt', 15) !!} Automatic</b>
                @foreach ($autoNext as [$ic, $text])<span>{!! $UI::icon($ic, 14) !!} {{ $text }}</span>@endforeach
            </div>
        @endif

        @if (! empty($actions))
            <div class="action-box">
                <h3 style="margin-top:0" class="o-next-h">{!! $UI::icon('bolt', 18) !!} Next step</h3>

                @if ($order->order_status === 'return_requested')
                    <p><b>Return reason:</b> {{ $returnReason ?? '—' }}</p>
                @endif

                @foreach (collect($actions)->sortBy(fn ($a, $k) => $k === $primary ? 0 : 1)->all() as $key => $a)
                    @continue($key === 'cancel')
                    @if ($key === 'handover')
                        {{-- Delivery handover: provider, tracking, time and note in ONE step --}}
                        <form method="POST" action="{{ route('admin.orders.action', $order) }}" class="stack handover" style="margin-bottom:12px" data-dirty-guard>
                            @csrf
                            <input type="hidden" name="action" value="handover">
                            <p class="small muted" style="margin:0">Give the parcel to the courier or rider, then confirm. The status changes to <b>Handed over to delivery</b> and the customer is notified with these details. It is <b>not</b> marked delivered.</p>
                            <div class="form-grid">
                                <div class="field"><label for="provider">Delivery provider *</label>
                                    <input id="provider" name="provider" list="providers" required maxlength="100" value="{{ old('provider', $lastProvider) }}" placeholder="e.g. Royal Express">
                                    <datalist id="providers">@foreach ($providers as $pr)<option value="{{ $pr }}">@endforeach</datalist>
                                    <div class="o-chips">@foreach ($providers as $pr)<button type="button" class="o-chip {{ old('provider', $lastProvider) === $pr ? 'on' : '' }}" data-provider-for="provider" data-provider="{{ $pr }}">{{ $pr }}</button>@endforeach</div>
                                    @error('provider')<div class="error">{{ $message }}</div>@enderror</div>
                                <div class="field"><label for="tracking_number">Tracking number (if any)</label>
                                    <input id="tracking_number" name="tracking_number" maxlength="100" value="{{ old('tracking_number') }}" placeholder="YGN-12345"></div>
                                <div class="field"><label for="handed_over_at">Handover date &amp; time</label>
                                    <input id="handed_over_at" type="datetime-local" name="handed_over_at" value="{{ old('handed_over_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->addMinutes(10)->format('Y-m-d\TH:i') }}"></div>
                                <div class="field"><label for="note-handover">Delivery note (optional)</label>
                                    <input id="note-handover" name="note" maxlength="500" value="{{ old('note') }}" placeholder="e.g. Rider Ko Min, arrives 3–5 PM"></div>
                            </div>
                            <button class="btn btn-coral" type="submit" style="align-self:flex-start">{!! $UI::icon('truck', 16) !!} Hand over to delivery</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.orders.action', $order) }}" class="stack" style="margin-bottom:12px">
                            @csrf
                            <input type="hidden" name="action" value="{{ $key }}">
                            @if ($key === 'process')
                                <p class="small muted" style="margin:0">Pick and pack the items below.</p>
                            @elseif ($key === 'ready')
                                <p class="small muted" style="margin:0">{{ isset($actions['handover']) ? 'Optional: packed but the courier has not come yet.' : 'Items packed and labelled – waiting for the courier.' }}</p>
                            @elseif ($key === 'deliver')
                                <p class="small muted" style="margin:0">Only when the courier confirms the parcel reached the customer (the customer can also confirm it themselves). Handed over {{ $order->handed_over_at?->format('j M, g:i A') }} to {{ $order->delivery_provider }}.</p>
                            @elseif ($key === 'approve_return')
                                <label class="check"><input type="checkbox" name="restock" value="1" checked> Put returned items back in stock</label>
                                <p class="small muted" style="margin:0">Refund {{ ks($order->total_amount) }} and change the status to Returned.</p>
                            @elseif ($key === 'reject_return')
                                <div class="field" style="margin:0"><label for="note-reject">Reason for the customer</label><input id="note-reject" name="note" placeholder="e.g. Item was used"></div>
                            @elseif ($key === 'complete')
                                <p class="small muted" style="margin:0">No return requested: complete the order now{{ $settings['auto_complete_days'] ? ' (it also completes automatically '.$settings['auto_complete_days'].' days after delivery)' : '' }}.</p>
                            @endif
                            <button class="btn {{ $key === $primary ? 'btn-coral' : 'btn-light' }}" type="submit" style="align-self:flex-start">{!! $UI::icon($UI::STEP[$key][1] ?? 'check', 16) !!} {{ $a['text'] }}</button>
                        </form>
                    @endif
                @endforeach

                @if (isset($actions['cancel']))
                    <details class="cancel-box">
                        <summary class="small">Cancel this order…</summary>
                        <form method="POST" action="{{ route('admin.orders.action', $order) }}" class="stack" style="margin-top:10px" data-confirm="Cancel order {{ $order->code() }}? Stock goes back{{ $order->payment_status === 'paid' ? ' and the payment is marked for refund' : '' }}.">
                            @csrf
                            <input type="hidden" name="action" value="cancel">
                            <div class="field" style="margin:0"><label for="note-cancel">Reason for the customer</label><input id="note-cancel" name="note" maxlength="500" placeholder="e.g. Item out of stock"></div>
                            <button class="btn btn-light" type="submit" style="align-self:flex-start;color:var(--red)">{!! $UI::icon('x', 16) !!} Cancel order</button>
                        </form>
                    </details>
                @endif
            </div>
        @elseif ($order->order_status !== 'pending')
            <div class="card"><b>No more steps.</b> <span class="muted">This order is {{ strtolower(label($order->order_status)) }}.</span></div>
        @endif

        <div class="card">
            <h3>Order details</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Product</th><th>Qty</th><th>Unit price</th><th>Total</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td>{{ ks($item->unit_price) }}</td><td><b>{{ ks($item->line_total) }}</b></td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="stack" style="margin-top:14px;max-width:340px;margin-left:auto">
                <div class="row between"><span>Subtotal</span><b>{{ ks($order->subtotal) }}</b></div>
                <div class="row between"><span>Delivery fee</span><b>{{ ks($order->delivery_fee) }}</b></div>
                <div class="row between" style="font-size:20px"><span>Total</span><b>{{ ks($order->total_amount) }}</b></div>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h3>Customer &amp; delivery</h3>
            <p style="margin:0"><a href="{{ route('admin.users.show', $order->user) }}"><b>{{ $order->user->name }}</b></a><br>
                {{ $order->recipient_name }} · {{ $order->delivery_phone }}<br>{{ $order->delivery_address }}</p>
            @if ($order->customer_note)<p class="small" style="margin:8px 0 0"><b>Customer note:</b> {{ $order->customer_note }}</p>@endif
            @if ($order->hasDeliveryInfo())
                <dl class="kv" style="margin-top:12px">
                    <dt>Provider</dt><dd>{{ $order->delivery_provider ?? '—' }}</dd>
                    <dt>Tracking no.</dt><dd>{{ $order->tracking_number ?? '—' }}</dd>
                    <dt>Handed over</dt><dd>{{ $order->handed_over_at?->format('j M Y, g:i A') ?? '—' }}@if ($order->handedOverBy) <span class="small muted">by {{ $order->handedOverBy->name }}</span>@endif</dd>
                    @if ($order->delivery_note)<dt>Note</dt><dd>{{ $order->delivery_note }}</dd>@endif
                    @if ($order->delivered_at)<dt>Delivered</dt><dd>{{ $order->delivered_at->format('j M Y, g:i A') }}</dd>@endif
                </dl>
            @endif
        </div>

        <div class="card">
            <h3>Payments</h3>
            @forelse ($order->payments as $p)
                <div class="row between small" style="margin-bottom:6px"><span>{{ $p->payment_method }} · {{ $p->transaction_reference ?? '—' }}
                    @if ($p->receipt_image)<br><a href="{{ route('pay.proof', $p) }}" data-lightbox data-caption="{{ $p->payment_method }} · {{ ks($p->amount) }} · ref {{ $p->transaction_reference ?? '—' }}">View payment screenshot</a>@endif
                    @if ($p->awaitingVerification())<br><a href="{{ route('admin.payments.index') }}">Verify this payment</a>@endif</span>
                    <span>{{ ks($p->amount) }} <span class="badge badge-{{ $p->payment_status }}">{{ label($p->payment_status) }}</span></span></div>
            @empty
                <p class="muted small" style="margin:0">No payment yet.</p>
            @endforelse
        </div>

        <div class="card">
            <h3>Status history</h3>
            <ol class="timeline">
                @foreach ($order->statusHistory as $h)
                    <li><b>{{ label($h->status) }}</b> <span class="small muted">{{ $h->changed_at->format('j M, g:i A') }} · {{ $h->changer->name ?? 'System' }}</span>
                        @if ($h->note)<br><span class="small">{{ $h->note }}</span>@endif</li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
</div>
@endsection
