@extends('layouts.admin')
@section('title', 'Orders')

@php
    use App\Support\OrderUi as UI;
    // v2.3 pipeline: one card per step, in order; the smaller links below hold the finished ones.
    $pipeline = ['pending', 'confirmed', 'processing', 'ready_for_delivery', 'handed_over', 'delivered', 'return_requested'];
    $closed = ['completed' => 'Completed', 'returned' => 'Returned', 'cancelled' => 'Cancelled', 'all' => 'All orders'];
    $auto = array_filter([
        $settings['auto_process_on_paid'] ? 'paid orders start packing' : null,
        $settings['handover_from_processing'] ? 'hand over straight from packing' : null,
        $settings['remind_receipt_days'] ? 'receipt reminder after '.$settings['remind_receipt_days'].'d' : null,
        $settings['auto_deliver_days'] ? 'auto-delivered after '.$settings['auto_deliver_days'].'d' : null,
        $settings['auto_complete_days'] ? 'auto-complete '.$settings['auto_complete_days'].'d after delivery' : null,
    ]);
    $rowSteps = ['process', 'ready', 'deliver', 'complete'];   // one-click from the list
@endphp

@section('content')
<div class="page-title">
    <div>
        <h1>Orders</h1>
        <p class="small muted" style="margin:4px 0 0">Click a step to filter. Each row shows the one thing to do next.</p>
    </div>
    <div class="row" style="gap:8px">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="o-search" role="search">
            <input type="hidden" name="status" value="{{ $status }}">
            {!! UI::icon('search', 16) !!}
            <label for="q" class="sr-only">Search orders</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Order no., name or tracking no.">
        </form>
        <button type="button" class="btn btn-light btn-sm o-auto-btn" data-open-dialog="automation-dialog">
            {!! UI::icon('bolt', 16) !!} Automation <span class="o-auto-n">{{ count($auto) }} on</span>
        </button>
    </div>
</div>

<div data-live="orders-list">
    {{-- Pipeline: every step with its icon and how many orders are in it --}}
    <nav class="o-pipe" aria-label="Order steps">
        <a href="{{ route('admin.orders.index', ['status' => 'active']) }}" class="o-step o-step-need {{ $status === 'active' ? 'on' : '' }}" @if ($status === 'active') aria-current="page" @endif>
            <span class="o-ic">{!! UI::icon('bell', 20) !!}</span>
            <span class="o-n">{{ $counts['active'] }}</span>
            <span class="o-t">Needs you</span>
        </a>
        @foreach ($pipeline as $key)
            @php [$name, $icon, $tone] = UI::status($key); @endphp
            <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="o-step tone-{{ $tone }} {{ $status === $key ? 'on' : '' }} {{ ($counts[$key] ?? 0) ? '' : 'zero' }}" @if ($status === $key) aria-current="page" @endif>
                <span class="o-ic">{!! UI::icon($icon, 20) !!}</span>
                <span class="o-n">{{ $counts[$key] ?? 0 }}</span>
                <span class="o-t">{{ $name }}</span>
            </a>
        @endforeach
    </nav>
    <div class="o-subtabs">
        @foreach ($closed as $key => $text)
            <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="{{ $status === $key ? 'on' : '' }}" @if ($status === $key) aria-current="page" @endif>{{ $text }} <b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
        @if ($auto)
            <span class="o-autoline" title="Admin → Orders → Automation">{!! UI::icon('bolt', 14) !!} Automatic: {{ implode(' · ', $auto) }}</span>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.orders.bulk') }}" id="bulk-form" data-bulk>
        @csrf
        <input type="hidden" name="from_list" value="1">
        <div class="bulk-bar" data-bulk-bar hidden>
            <span><b data-bulk-count>0</b> selected</span>
            <button class="btn btn-light btn-sm" type="submit" name="action" value="process">{!! UI::icon('box', 15) !!} Start packing</button>
            <button class="btn btn-light btn-sm" type="submit" name="action" value="ready">{!! UI::icon('package-check', 15) !!} Mark ready</button>
            <button class="btn btn-coral btn-sm" type="button" data-handover-bulk>{!! UI::icon('truck', 15) !!} Hand over…</button>
            <button class="btn btn-light btn-sm" type="submit" name="action" value="deliver" data-confirm="Mark the selected orders as delivered? Only do this when the courier confirmed delivery.">{!! UI::icon('home-check', 15) !!} Mark delivered</button>
        </div>

        <div class="o-list" role="list">
            @if ($orders->count())
                <div class="o-head" aria-hidden="true">
                    <span><input type="checkbox" id="bulk-all" data-bulk-all aria-label="Select all"></span>
                    <span>Order</span><span>Customer</span><span>Total</span><span>Payment</span><span>Next step</span>
                </div>
            @endif
            @forelse ($orders as $order)
                @php
                    $next = $workflow->primary($order);
                    $allowed = $workflow->allowed($order);
                    [$sName, $sIcon, $sTone] = UI::status($order->order_status);
                    $selectable = (bool) array_intersect(array_keys($allowed), ['process', 'ready', 'handover', 'deliver']);
                    $waiting = in_array($order->stage(), ['confirmed', 'processing', 'ready_for_delivery', 'return_requested'], true)
                        && $order->updated_at->lt(now()->subDay());
                @endphp
                <div class="o-row tone-{{ $sTone }}" role="listitem">
                    <span class="o-chk">@if ($selectable)<input type="checkbox" name="orders[]" value="{{ $order->order_id }}" aria-label="Select {{ $order->code() }}" data-bulk-item>@endif</span>

                    <a class="o-main" href="{{ route('admin.orders.show', $order) }}">
                        <span class="o-ic" title="{{ $sName }}">{!! UI::icon($sIcon, 20) !!}</span>
                        <span>
                            <b>{{ $order->code() }}</b>
                            <span class="o-sub">{{ $order->items_count }} item{{ $order->items_count > 1 ? 's' : '' }} · {{ $order->created_at->diffForHumans(short: true) }}</span>
                            <span class="o-state">{!! UI::pill($order->order_status) !!}
                                @if ($waiting)<span class="o-late" title="No change for more than a day">{!! UI::icon('clock', 13) !!} {{ $order->updated_at->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, short: true) }}</span>@endif
                            </span>
                        </span>
                    </a>

                    <span class="o-cust">
                        <b>{{ $order->user->name ?? $order->recipient_name }}</b>
                        <span class="o-sub">{!! UI::icon('phone', 12) !!} {{ $order->delivery_phone }}</span>
                        @if ($order->delivery_provider && in_array($order->stage(), ['handed_over', 'delivered'], true))
                            <span class="o-sub">{!! UI::icon('truck', 12) !!} {{ $order->delivery_provider }}{{ $order->tracking_number ? ' · '.$order->tracking_number : '' }}</span>
                        @endif
                    </span>

                    <span class="o-total">{{ ks($order->total_amount) }}</span>

                    <span class="o-pay"><span class="badge badge-{{ $order->payment_status }}">{{ label($order->payment_status) }}</span></span>

                    <span class="o-act">
                        @if ($next === 'handover')
                            <button type="button" class="btn btn-coral btn-sm" data-handover data-url="{{ route('admin.orders.action', $order) }}" data-code="{{ $order->code() }}">{!! UI::icon('truck', 15) !!} Hand over</button>
                            @if (isset($allowed['ready']))
                                <button class="icon-btn o-mini" type="submit" formaction="{{ route('admin.orders.action', $order) }}" name="action" value="ready" title="Mark ready (optional)" aria-label="Mark {{ $order->code() }} ready for delivery">{!! UI::icon('package-check', 16) !!}</button>
                            @endif
                        @elseif (in_array($next, $rowSteps, true))
                            <button class="btn {{ $next === 'complete' ? 'btn-light' : 'btn-coral' }} btn-sm" type="submit" formaction="{{ route('admin.orders.action', $order) }}" name="action" value="{{ $next }}"
                                @if ($next === 'deliver') data-confirm="Mark {{ $order->code() }} delivered? The customer can also confirm it themselves." @endif>{!! UI::icon(UI::STEP[$next][1], 15) !!} {{ UI::STEP[$next][0] }}</button>
                        @elseif ($next === 'approve_return')
                            <a class="btn btn-coral btn-sm" href="{{ route('admin.orders.show', $order) }}">{!! UI::icon('undo', 15) !!} Review return</a>
                        @elseif ($order->order_status === 'pending')
                            <span class="o-wait">{!! UI::icon('wallet', 14) !!} Waiting for payment</span>
                        @elseif (in_array($order->stage(), ['handed_over'], true))
                            <span class="o-wait">{!! UI::icon('clock', 14) !!} Waiting for customer</span>
                        @else
                            <span class="o-wait">{!! UI::icon('check', 14) !!} Nothing to do</span>
                        @endif
                        <a class="o-go" href="{{ route('admin.orders.show', $order) }}" aria-label="Open {{ $order->code() }}">{!! UI::icon('chev', 18) !!}</a>
                    </span>
                </div>
            @empty
                <div class="o-empty">
                    <span class="o-ic">{!! UI::icon('check', 26) !!}</span>
                    <b>{{ $status === 'active' ? 'All caught up!' : 'No orders here.' }}</b>
                    <span class="muted small">{{ $status === 'active' ? 'Nothing is waiting for you. New paid orders appear here automatically.' : 'Try another step above.' }}</span>
                </div>
            @endforelse
        </div>
    </form>
    {{ $orders->links() }}
</div>

{{-- Hand over dialog (one order from its row, or all ticked orders with the same courier) --}}
<dialog class="o-dialog" id="handover-dialog" aria-labelledby="ho-title">
    <form method="POST" action="" class="stack" data-handover-form>
        @csrf
        <input type="hidden" name="action" value="handover">
        <input type="hidden" name="from_list" value="1">
        <div data-ho-orders></div>
        <div class="o-dlg-head">
            <span class="o-ic tone-purple">{!! UI::icon('truck', 22) !!}</span>
            <div><h3 id="ho-title" style="margin:0">Hand over to delivery</h3>
                <p class="small muted" style="margin:2px 0 0" data-ho-code></p></div>
            <button type="button" class="o-x" data-close-dialog aria-label="Close">×</button>
        </div>
        <p class="small muted" style="margin:0">The customer is notified with these details. The order is <b>not</b> marked delivered – the customer confirms it{{ $settings['auto_deliver_days'] ? ', or it is marked delivered automatically after '.$settings['auto_deliver_days'].' days' : '' }}.</p>
        <div class="field"><label for="ho-provider">Delivery provider *</label>
            <input id="ho-provider" name="provider" list="ho-providers" required maxlength="100" value="{{ $lastProvider }}" placeholder="e.g. Royal Express">
            <datalist id="ho-providers">@foreach ($providers as $pr)<option value="{{ $pr }}">@endforeach</datalist>
            <div class="o-chips">@foreach ($providers as $pr)<button type="button" class="o-chip" data-provider="{{ $pr }}">{{ $pr }}</button>@endforeach</div>
        </div>
        <div class="form-grid">
            <div class="field" data-ho-tracking><label for="ho-tracking">Tracking number (if any)</label>
                <input id="ho-tracking" name="tracking_number" maxlength="100" placeholder="YGN-12345"></div>
            <div class="field"><label for="ho-at">Date &amp; time</label>
                <input id="ho-at" type="datetime-local" name="handed_over_at" value="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->addMinutes(10)->format('Y-m-d\TH:i') }}"></div>
        </div>
        <div class="field"><label for="ho-note">Note for the customer (optional)</label>
            <input id="ho-note" name="note" maxlength="500" placeholder="e.g. Rider Ko Min, arrives 3–5 PM"></div>
        <div class="row" style="justify-content:flex-end;gap:8px">
            <button type="button" class="btn btn-light" data-close-dialog data-no-busy>Back</button>
            <button type="submit" class="btn btn-coral">{!! UI::icon('truck', 16) !!} Hand over</button>
        </div>
    </form>
</dialog>

{{-- Automation settings --}}
<dialog class="o-dialog o-dialog-wide" id="automation-dialog" aria-labelledby="au-title">
    <form method="POST" action="{{ route('admin.orders.automation') }}" class="stack">
        @csrf
        <div class="o-dlg-head">
            <span class="o-ic tone-amber">{!! UI::icon('bolt', 22) !!}</span>
            <div><h3 id="au-title" style="margin:0">Order automation</h3>
                <p class="small muted" style="margin:2px 0 0">Fewer status clicks. Every automatic change is written to the order history as "System".</p></div>
            <button type="button" class="o-x" data-close-dialog aria-label="Close">×</button>
        </div>

        <label class="o-rule">
            <span class="o-ic tone-blue">{!! UI::icon('box', 18) !!}</span>
            <span><b>Start packing when payment is verified</b>
                <small>Approving a payment (or a card payment) moves the order straight to <i>Packing</i> – no "Start packing" click.</small></span>
            <input type="hidden" name="auto_process_on_paid" value="0">
            <input type="checkbox" class="o-switch" name="auto_process_on_paid" value="1" @checked($settings['auto_process_on_paid'])>
        </label>
        <label class="o-rule">
            <span class="o-ic tone-teal">{!! UI::icon('truck', 18) !!}</span>
            <span><b>Hand over straight from Packing</b>
                <small>Skip the "Mark ready" step: the main button on a packing order is <i>Hand over</i>. ("Mark ready" stays available.)</small></span>
            <input type="hidden" name="handover_from_processing" value="0">
            <input type="checkbox" class="o-switch" name="handover_from_processing" value="1" @checked($settings['handover_from_processing'])>
        </label>
        <div class="o-rule">
            <span class="o-ic tone-purple">{!! UI::icon('bell', 18) !!}</span>
            <span><b>Remind the customer to confirm receipt</b>
                <small>Sends "Did your order arrive?" once, so customers tap <i>I received my order</i> themselves. 0 = off.</small></span>
            <span class="o-days"><input type="number" name="remind_receipt_days" min="0" max="30" value="{{ $settings['remind_receipt_days'] }}" aria-label="Reminder after days"> days after handover</span>
        </div>
        <div class="o-rule">
            <span class="o-ic tone-green">{!! UI::icon('home-check', 18) !!}</span>
            <span><b>Mark delivered automatically</b>
                <small>If the customer has not confirmed and reported nothing. Off by default – turn on only if your couriers are reliable. 0 = off.</small></span>
            <span class="o-days"><input type="number" name="auto_deliver_days" min="0" max="60" value="{{ $settings['auto_deliver_days'] }}" aria-label="Auto delivered after days"> days after handover</span>
        </div>
        <div class="o-rule">
            <span class="o-ic tone-green">{!! UI::icon('check', 18) !!}</span>
            <span><b>Complete automatically</b>
                <small>Closes the return window: delivered orders without a return request become <i>Completed</i>. 0 = off (complete by hand).</small></span>
            <span class="o-days"><input type="number" name="auto_complete_days" min="0" max="60" value="{{ $settings['auto_complete_days'] }}" aria-label="Auto complete after days"> days after delivery</span>
        </div>
        <p class="small muted" style="margin:0;font-size:12px">The time-based rules run every hour (<code>php artisan schedule:work</code>) and also whenever an admin opens Orders, so they work without a cron job.</p>
        <div class="row" style="justify-content:flex-end;gap:8px">
            <button type="button" class="btn btn-light" data-close-dialog data-no-busy>Cancel</button>
            <button type="submit" class="btn btn-coral">Save automation</button>
        </div>
    </form>
</dialog>
@endsection
