<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

/**
 * Flowchart "Cart": Display products in cart → Remove product from cart? → Place product order. Screen 07.
 *
 * v2.2
 *  - Open to guests (the cart lives in the session until they sign in – see CartService).
 *  - "Add to cart" never goes to checkout: the shopper stays on the page, the header badge updates
 *    (JSON for the page script, or redirect back with a message without JavaScript).
 *  - Quantity changes / removals answer with JSON totals so the cart page updates instantly.
 *  - Checkout itself (routes /checkout/*) still needs an account; guests are sent to sign in and
 *    come straight back to checkout afterwards.
 */
class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index()
    {
        $lines = $this->cart->lines();

        return view('cart.index', [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal(),
            'deliveryFee' => (float) config('shop.delivery_fee'),
            'suggested' => Product::available()->with('inventory', 'category', 'animalCategory')
                ->whereNotIn('product_id', $lines->pluck('key'))->inRandomOrder()->take(4)->get(),
        ]);
    }

    /** Add to cart (stay on the page) – or "Buy now" on the product page (explicit checkout button). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $product = Product::available()->with('inventory')->findOrFail($data['product_id']);

        try {
            $inCart = $this->cart->add($product, (int) $data['quantity']);
        } catch (\DomainException $e) {
            return $this->fail($request, $e->getMessage());
        }

        $message = $data['quantity'] > 1
            ? "{$data['quantity']} × {$product->name} added to your cart."
            : "{$product->name} was added to your cart.";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'product_id' => $product->product_id, 'in_cart' => $inCart] + $this->cart->summary());
        }
        if ($request->input('action') === 'buy') {
            return redirect()->route('checkout.invoice');   // the separate, explicit "Buy now" button
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        if (! $this->cart->quantityOf($product->product_id)) {
            return $this->fail($request, 'This product is no longer in your cart.', 404);
        }

        try {
            $qty = $this->cart->set($product, (int) $data['quantity']);
        } catch (\DomainException $e) {
            return $this->fail($request, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'product_id' => $product->product_id, 'quantity' => $qty,
                'line_total' => $qty * (float) $product->price, 'line_total_formatted' => ks($qty * (float) $product->price)] + $this->cart->summary());
        }

        return back();
    }

    /** "Remove product from cart?" – Yes. */
    public function destroy(Request $request, Product $product)
    {
        $this->cart->remove($product);
        $message = "{$product->name} was removed from your cart.";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'product_id' => $product->product_id] + $this->cart->summary());
        }

        return back()->with('success', $message);
    }

    /** Badge / mini summary for the page script (e.g. after the cart changed in another tab). */
    public function summary()
    {
        return response()->json($this->cart->summary())->header('Cache-Control', 'no-store');
    }

    private function fail(Request $request, string $message, int $status = 422)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message] + $this->cart->summary(), $status);
        }

        return back()->with('error', $message);
    }
}
