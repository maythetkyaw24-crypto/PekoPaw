{{-- Invoice lines: from the cart (before the order exists) or from an order. --}}
<div class="table-wrap">
    <table>
        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @if ($cart)
            @foreach ($cart->items as $item)
                <tr><td><b>{{ $item->product->name }}</b></td><td class="num">{{ $item->quantity }}</td><td class="num">{{ ks($item->product->price) }}</td><td class="num"><b>{{ ks($item->quantity * $item->product->price) }}</b></td></tr>
            @endforeach
        @else
            @foreach ($order->items as $item)
                <tr><td><b>{{ $item->product_name }}</b></td><td class="num">{{ $item->quantity }}</td><td class="num">{{ ks($item->unit_price) }}</td><td class="num"><b>{{ ks($item->line_total) }}</b></td></tr>
            @endforeach
        @endif
        </tbody>
    </table>
</div>
@php($sub = $cart ? $cart->subtotal() : (float) $order->subtotal)
<div style="max-width:320px;margin-left:auto;margin-top:8px">
    <div class="sum-row"><span>Subtotal</span><b>{{ ks($sub) }}</b></div>
    <div class="sum-row"><span>Delivery fee</span><b>{{ ks($deliveryFee) }}</b></div>
    <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b>{{ ks($sub + $deliveryFee) }}</b></div>
</div>
