@extends('layouts.app')
@section('title', 'Order '.$order->code())

@php
    $paid = $order->payments->where('payment_status', 'paid')->sortByDesc('paid_at')->first() ?? $order->payments->where('payment_status', 'refunded')->first();
    // v2.2 delivery progress (legacy packed / shipped rows map to the new steps)
    $flow = ['confirmed' => 'Confirmed (paid)', 'processing' => 'Processing', 'ready_for_delivery' => 'Ready for delivery',
        'handed_over' => 'Handed over to delivery', 'delivered' => 'Delivered', 'completed' => 'Completed'];
    $order_keys = array_keys($flow);
    $pos = array_search($order->stage(), $order_keys, true);
    $review = $order->payments->first(fn ($p) => $p->awaitingVerification());   // QR / transfer sent, admin checking
    $unpaid = $order->payment_status !== 'paid' && ! in_array($order->order_status, ['returned', 'cancelled']);
@endphp

@section('hero')
    @include('partials.page-hero', [
        'crumbs' => [['Order history', route('history')], [($unpaid ? 'Invoice ' : 'Receipt ').$order->receiptNo()]],
        'eyebrow' => $unpaid ? 'Payment needed' : null,
        'live' => 'order-hero',
        'title' => $unpaid ? 'Your order is <em>waiting for payment</em>' : match ($order->stage()) {
            'returned' => 'Your order was <em>returned</em>',
            'cancelled' => 'This order was <em>cancelled</em>',
            'handed_over' => 'Your order is <em>on its way</em>',
            'delivered', 'completed' => 'Your order was <em>delivered</em>',
            default => 'Thank you! Your order is <em>confirmed</em>.',
        },
        'sub' => $unpaid ? 'Your order and invoice are saved. Pay to start packing.' : ($order->stage() === 'handed_over' && $order->delivery_provider ? 'Handed over to '.$order->delivery_provider.' – usually 1–3 days in Yangon.' : 'Estimated delivery: 1–3 days in Yangon.'),
        ] + \App\Support\Wizard::shop($unpaid ? 4 : 6, true) + [
    ])
@endsection

@section('content')
<section class="section" style="padding-top:10px">
    <div class="container layout-side" data-live="order-{{ $order->order_id }}">
        <div class="card receipt">
            <div class="receipt-head">
                <div class="row" style="flex-wrap:nowrap;align-items:flex-start">
                    <span class="logo-mark" aria-hidden="true" style="font-style:normal">✓</span>
                    <div><span class="eyebrow">{{ $unpaid ? 'Invoice' : 'Receipt' }}</span><h2>{{ $unpaid ? $order->invoiceNo() : $order->receiptNo() }}</h2></div>
                </div>
                <span class="badge badge-{{ $order->payment_status }}">{{ label($order->payment_status) }}</span>
            </div>
            <div class="receipt-body">
                <div class="meta">
                    <div><span>Order no.</span><b>{{ $order->code() }}</b></div>
                    <div><span>{{ $paid ? 'Paid on' : 'Ordered on' }}</span><b>{{ ($paid?->paid_at ?? $order->created_at)->format('j M Y, g:i A') }}</b></div>
                    <div><span>Payment</span><b>{{ $paid->payment_method ?? '—' }}</b></div>
                    <div><span>Transaction</span><b>{{ $paid->transaction_reference ?? '—' }}</b></div>
                </div>
                @include('checkout._lines', ['cart' => null, 'order' => $order, 'deliveryFee' => (float) $order->delivery_fee])

                @if (in_array($order->order_status, ['delivered', 'completed']))
                    <div class="alert alert-info" style="margin-top:14px">Enjoying your products? Open a product to write a review.
                        @foreach ($order->items as $i)@if ($i->product && ! $i->review) <a href="{{ route('shop.show', $i->product) }}">{{ $i->product_name }}</a>@endif @endforeach</div>
                @endif
            </div>
        </div>

        <aside class="stack sticky">
            @if ($unpaid && $review)
                <div class="card status-card">
                    <h3 style="margin:0 0 4px">Payment being verified</h3>
                    <p class="small" style="margin:0">{{ ks($review->amount) }} with {{ $review->payment_method }} · Ref {{ $review->transaction_reference }}<br>Sent {{ $review->submitted_at->diffForHumans() }}. You will get a notification when it is checked.</p>
                    @if ($review->receipt_image)<a class="small" href="{{ route('pay.proof', $review) }}" target="_blank" rel="noopener">View your screenshot</a>@endif
                </div>
            @elseif ($unpaid)
                <div class="card">
                    <h3>Pay for this order</h3>
                    <p class="small">Total {{ ks($order->total_amount) }} · scan a QR code (KBZPay, WavePay …) or pay by card.</p>
                    <a class="btn btn-primary btn-block" href="{{ route('orders.pay', $order) }}">Pay now <span class="arrow" aria-hidden="true"></span></a>
                </div>
            @endif
            <div class="card delivery-card">
                <span class="label">Delivery to</span>
                <p class="small" style="margin:0"><b style="color:var(--text)">{{ $order->recipient_name }}</b> · {{ $order->delivery_phone }}<br>{{ $order->delivery_address }}</p>
                @if ($order->hasDeliveryInfo())
                    <dl>
                        <dt>Courier</dt><dd>{{ $order->delivery_provider ?? '—' }}</dd>
                        @if ($order->tracking_number)<dt>Tracking no.</dt><dd>{{ $order->tracking_number }}</dd>@endif
                        @if ($order->handed_over_at)<dt>Handed over</dt><dd>{{ $order->handed_over_at->format('j M Y, g:i A') }}</dd>@endif
                        @if ($order->delivery_note)<dt>Note</dt><dd>{{ $order->delivery_note }}</dd>@endif
                        @if ($order->delivered_at)<dt>Delivered</dt><dd>{{ $order->delivered_at->format('j M Y, g:i A') }}</dd>@endif
                    </dl>
                @endif
                @if (in_array($order->stage(), ['handed_over'], true))
                    <form method="POST" action="{{ route('account.orders.received', $order) }}" style="margin-top:12px">
                        @csrf
                        <button class="btn btn-primary btn-block" type="submit">I received my order</button>
                        <p class="xs muted" style="margin:6px 0 0">Tap this once the parcel is in your hands.</p>
                    </form>
                @endif
            </div>
            <div class="card">
                <span class="label">Order status</span>
                @if (in_array($order->order_status, ['return_requested', 'returned', 'cancelled']) || $unpaid)
                    <p style="margin:6px 0 0"><span class="badge badge-{{ $order->stage() }}">{{ label($order->order_status) }}</span></p>
                    @if ($order->order_status === 'cancelled')<p class="xs muted" style="margin:6px 0 0">{{ $order->statusHistory->where('status', 'cancelled')->last()?->note }}</p>@endif
                @else
                    <ul class="timeline" style="margin-top:8px">
                        @foreach ($flow as $key => $text)
                            @php($i = array_search($key, $order_keys))
                            <li class="{{ $pos !== false && $i <= $pos ? '' : 'todo' }}">{{ $text }}</li>
                        @endforeach
                    </ul>
                @endif
                <p class="xs muted" style="margin:6px 0 0">This updates by itself as our team packs and ships your order.</p>
            </div>
            @if ($order->order_status === 'delivered')
                <form method="POST" action="{{ route('account.orders.return', $order) }}" class="card">
                    @csrf
                    <span class="label">Problem with your order?</span>
                    @php($retDays = \App\Support\Settings::days('auto_complete_days'))
                    <p class="xs muted">You can request a return{{ $retDays ? ' within '.$retDays.' days of delivery' : '' }}.</p>
                    <label for="reason" class="sr-only">Reason</label>
                    <textarea id="reason" name="reason" required maxlength="500" placeholder="e.g. Item arrived damaged"></textarea>
                    <button class="btn btn-ghost btn-block" type="submit" style="margin-top:10px">Request return</button>
                </form>
            @endif
            <button class="btn btn-ghost" type="button" onclick="window.print()" data-no-busy>Download receipt</button>
            <a class="btn btn-primary" href="{{ route('history') }}">Track in order history <span class="arrow" aria-hidden="true"></span></a>
            <a class="link" href="{{ route('shop.index') }}" style="align-self:flex-start">Continue shopping →</a>
        </aside>
    </div>
</section>
@endsection
