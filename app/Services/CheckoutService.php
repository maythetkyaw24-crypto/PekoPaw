<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Turn the customer's cart into an order in ONE transaction:
     * lock stock rows, check quantities, copy name/price snapshots,
     * reduce stock, write the first status history row and empty the cart.
     */
    public function placeOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $cart = $user->cart()->with('items.product')->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            // Delivery details: saved address or a new one typed at checkout.
            $address = null;
            if (! empty($data['address_id'])) {
                $address = Address::where('user_id', $user->user_id)->findOrFail($data['address_id']);
                $recipient = $address->recipient_name;
                $phone = $address->phone;
                $fullAddress = $address->fullAddress();
            } else {
                $recipient = $data['recipient_name'];
                $phone = $data['delivery_phone'];
                $fullAddress = $data['delivery_address'];
            }

            $subtotal = 0;
            $lines = [];
            foreach ($cart->items as $item) {
                $stock = Inventory::where('product_id', $item->product_id)->lockForUpdate()->first();

                if (! $item->product->is_active || ! $stock || $stock->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Sorry, only ".($stock->stock_quantity ?? 0)." left of {$item->product->name}.",
                    ]);
                }

                $lineTotal = $item->quantity * (float) $item->product->price;
                $subtotal += $lineTotal;
                $lines[] = [$item, $stock, $lineTotal];
            }

            $deliveryFee = config('shop.delivery_fee');

            $order = Order::create([
                'user_id' => $user->user_id,
                'address_id' => $address?->address_id,
                'recipient_name' => $recipient,
                'delivery_phone' => $phone,
                'delivery_address' => $fullAddress,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount' => 0,
                'total_amount' => $subtotal + $deliveryFee,
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
                'customer_note' => $data['customer_note'] ?? null,
            ]);

            foreach ($lines as [$item, $stock, $lineTotal]) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->product->price,
                    'line_total' => $lineTotal,
                ]);
                $stock->decrement('stock_quantity', $item->quantity);
            }

            $order->statusHistory()->create([
                'status' => 'pending',
                'changed_by' => null,
                'note' => 'Order placed by customer',
            ]);

            $cart->items()->delete();

            return $order;
        });
    }
}
