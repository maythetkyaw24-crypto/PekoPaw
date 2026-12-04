<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Flowchart "Product shopping" after the cart:
 * Display order → Place product order & invoice → Select address / input address → Select payment method (KBZPay / AYA Pay / Visa)
 * → Mock payment gateway → Payment successful? → Display receipt.
 * Screens 08 (Order & invoice), 09 (Delivery address), 10 (Payment method).
 */
class CheckoutController extends Controller
{
    /** Screen 08 – order & invoice preview of the cart. */
    public function invoice(Request $request)
    {
        $cart = $this->cart($request);
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return view('checkout.invoice', [
            'cart' => $cart,
            'deliveryFee' => config('shop.delivery_fee'),
            'step' => 2,
        ]);
    }

    /** Screen 09 – select a saved address or input a new one. */
    public function address(Request $request)
    {
        $cart = $this->cart($request);
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return view('checkout.address', [
            'cart' => $cart,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
            'selected' => session('checkout.address_id'),
            'deliveryFee' => config('shop.delivery_fee'),
            'step' => 3,
        ]);
    }

    public function saveAddress(Request $request)
    {
        $user = $request->user();

        if ($request->input('address_id') && $request->input('address_id') !== 'new') {
            $address = Address::where('user_id', $user->user_id)->findOrFail($request->input('address_id'));
        } else {
            $request->merge(['phone' => \App\Support\Rules::cleanPhone($request->input('phone'))]);
            $data = $request->validate([
                'recipient_name' => ['required', 'string', 'max:100'],
                'phone' => \App\Support\Rules::phone(),
                'street_address' => ['required', 'string', 'max:500'],
                'township' => ['required', 'string', 'max:100'],
                'city' => ['required', 'string', 'max:100'],
                'postal_code' => ['nullable', 'string', 'max:20'],
            ], \App\Support\Rules::messages());
            $isDefault = ! $user->addresses()->exists();
            $address = $user->addresses()->create($data + ['is_default' => $isDefault]);
        }

        session(['checkout.address_id' => $address->address_id]);

        return redirect()->route('checkout.payment');
    }

    /** Screen 10 – choose KBZPay, AYA Pay or Visa. */
    public function payment(Request $request)
    {
        $cart = $this->cart($request);
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }
        $address = Address::where('user_id', $request->user()->user_id)->find(session('checkout.address_id'));
        if (! $address) {
            return redirect()->route('checkout.address')->with('error', 'Please choose a delivery address first.');
        }

        return view('checkout.payment', [
            'cart' => $cart,
            'address' => $address,
            'deliveryFee' => config('shop.delivery_fee'),
            'step' => 4,
            'order' => null,
        ]);
    }

    /** Place product order & invoice (saved in the database, stock reserved) → open the payment gateway. */
    public function place(Request $request, CheckoutService $checkout)
    {
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'payment_method_id')->where('is_active', true)],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ], ['payment_method_id.required' => 'Please choose a payment method.', 'payment_method_id.exists' => 'That payment method is not available any more. Please choose another.']);

        $addressId = session('checkout.address_id');
        if (! $addressId) {
            return redirect()->route('checkout.address')->with('error', 'Please choose a delivery address first.');
        }

        $order = $checkout->placeOrder($request->user(), ['address_id' => $addressId, 'customer_note' => $data['customer_note'] ?? null]);
        session()->forget('checkout.address_id');

        $payment = $this->newPayment($order, PaymentMethod::findOrFail($data['payment_method_id']));

        return redirect()->route('pay.gateway', $payment);
    }

    /** Unpaid order from Order history → choose a method again. */
    public function payOrder(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->user_id, 403);
        if ($order->payment_status === 'paid' || $order->order_status === 'cancelled') {
            return redirect()->route('account.orders.show', $order);
        }
        if ($order->payments()->where('payment_status', 'pending')->whereNotNull('submitted_at')->exists()) {
            return redirect()->route('account.orders.show', $order)->with('warning', 'Your payment is being checked by our team. You will get a notification when it is verified.');
        }

        if ($request->isMethod('post')) {
            $data = $request->validate([
                'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'payment_method_id')->where('is_active', true)],
            ], ['payment_method_id.required' => 'Please choose a payment method.', 'payment_method_id.exists' => 'That payment method is not available any more. Please choose another.']);

            return redirect()->route('pay.gateway', $this->newPayment($order, PaymentMethod::findOrFail($data['payment_method_id'])));
        }

        return view('checkout.payment', [
            'cart' => null,
            'order' => $order->load('items'),
            'address' => null,
            'deliveryFee' => (float) $order->delivery_fee,
            'step' => 4,
        ]);
    }

    private function newPayment(Order $order, PaymentMethod $method): Payment
    {
        $order->payments()->where('payment_status', 'pending')->whereNull('submitted_at')->update(['payment_status' => 'failed']);
        $order->update(['payment_status' => 'pending']);

        return Payment::create([
            'order_id' => $order->order_id,
            'booking_id' => null,
            'payment_method' => $method->name,          // name snapshot (history keeps it if the method is renamed / deleted)
            'payment_method_id' => $method->payment_method_id,
            'amount' => $order->total_amount,
            'payment_status' => 'pending',
        ]);
    }

    private function cart(Request $request)
    {
        return $request->user()->cart()->firstOrCreate([])->load('items.product.inventory', 'items.product.category');
    }
}
