<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Support\Realtime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * v2.2 – one cart API for guests and signed-in customers.
 *
 *  - Guests: the cart lives in the session ("guest_cart" = [product_id => quantity]), so anyone can shop
 *    without an account.
 *  - Signed-in customers: the carts / cart_items tables (same as before).
 *  - Signing in or creating an account merges the guest cart into the customer's cart
 *    (AppServiceProvider listens to the Login event), so nothing is lost on the way to checkout.
 *
 * Lines are keyed by product_id for both, so routes and views do not care who is shopping.
 */
class CartService
{
    const SESSION_KEY = 'guest_cart';

    private ?Collection $lines = null;

    private function user(): ?User
    {
        return Auth::user();
    }

    /** Cart lines: objects with product, quantity, line_total (product loaded with inventory + category). */
    public function lines(): Collection
    {
        if ($this->lines !== null) return $this->lines;

        if ($user = $this->user()) {
            $cart = $user->cart()->with('items.product.inventory', 'items.product.category')->first();
            $rows = $cart ? $cart->items->filter(fn ($i) => $i->product)->map(fn ($i) => [$i->product, (int) $i->quantity]) : collect();
        } else {
            $raw = $this->guestRaw();
            $products = $raw ? Product::with('inventory', 'category')->whereIn('product_id', array_keys($raw))->get()->keyBy('product_id') : collect();
            $rows = collect($raw)->map(fn ($qty, $id) => $products->has($id) ? [$products[$id], (int) $qty] : null)->filter();
        }

        return $this->lines = $rows->filter(fn ($r) => $r[0]->is_active)->map(fn ($r) => (object) [
            'key' => $r[0]->product_id,
            'product' => $r[0],
            'quantity' => $r[1],
            'line_total' => $r[1] * (float) $r[0]->price,
        ])->values();
    }

    public function subtotal(): float
    {
        return (float) $this->lines()->sum('line_total');
    }

    /** Header badge – one light query for customers, no query for guests. */
    public function count(): int
    {
        if ($user = $this->user()) {
            return (int) DB::table('cart_items')->join('carts', 'carts.cart_id', '=', 'cart_items.cart_id')
                ->where('carts.user_id', $user->user_id)->sum('cart_items.quantity');
        }

        return (int) array_sum($this->guestRaw());
    }

    public function quantityOf(int $productId): int
    {
        if ($user = $this->user()) {
            return (int) DB::table('cart_items')->join('carts', 'carts.cart_id', '=', 'cart_items.cart_id')
                ->where('carts.user_id', $user->user_id)->where('cart_items.product_id', $productId)->value('cart_items.quantity');
        }

        return (int) ($this->guestRaw()[$productId] ?? 0);
    }

    /**
     * Add $qty (stock-checked). Returns the new quantity in the cart.
     * @throws \DomainException with a customer-friendly message when stock is short
     */
    public function add(Product $product, int $qty): int
    {
        return $this->set($product, $this->quantityOf($product->product_id) + $qty, true);
    }

    /** Set the exact quantity (1 … stock). */
    public function set(Product $product, int $qty, bool $adding = false): int
    {
        $product->loadMissing('inventory');
        $stock = (int) ($product->inventory->stock_quantity ?? 0);
        if (! $product->is_active || $stock < 1) {
            throw new \DomainException(__(':name is out of stock.', ['name' => $product->name]));
        }
        if ($qty > $stock) {
            $have = $this->quantityOf($product->product_id);
            throw new \DomainException($adding && $have > 0
                ? __('Only :count of :name in stock – you already have :have in your cart.', ['count' => $stock, 'name' => $product->name, 'have' => $have])
                : __('Only :count of :name in stock.', ['count' => $stock, 'name' => $product->name]));
        }
        $qty = max(1, min(99, $qty));

        if ($user = $this->user()) {
            $cart = $user->cart()->firstOrCreate([]);
            $cart->items()->updateOrCreate(['product_id' => $product->product_id], ['quantity' => $qty]);
            $cart->touch();
            $this->changed($user);
        } else {
            $raw = $this->guestRaw();
            $raw[$product->product_id] = $qty;
            session([self::SESSION_KEY => $raw]);
        }
        $this->lines = null;

        return $qty;
    }

    public function remove(Product $product): void
    {
        if ($user = $this->user()) {
            $cart = $user->cart;
            $cart?->items()->where('product_id', $product->product_id)->delete();
            $this->changed($user);
        } else {
            $raw = $this->guestRaw();
            unset($raw[$product->product_id]);
            session([self::SESSION_KEY => $raw]);
        }
        $this->lines = null;
    }

    /** After sign-in / registration: move the guest cart into the customer's cart (capped at stock). */
    public function mergeGuestCart(User $user): int
    {
        $raw = $this->guestRaw();
        if (! $raw) return 0;

        $moved = 0;
        DB::transaction(function () use ($user, $raw, &$moved) {
            $cart = $user->cart()->firstOrCreate([]);
            $products = Product::with('inventory')->whereIn('product_id', array_keys($raw))->get();
            foreach ($products as $product) {
                $stock = (int) ($product->inventory->stock_quantity ?? 0);
                if (! $product->is_active || $stock < 1) continue;
                $item = $cart->items()->firstOrNew(['product_id' => $product->product_id]);
                $item->quantity = min($stock, 99, ($item->exists ? $item->quantity : 0) + (int) $raw[$product->product_id]);
                $item->save();
                $moved++;
            }
            $cart->touch();
        });
        session()->forget(self::SESSION_KEY);
        $this->lines = null;
        if ($moved) $this->changed($user);

        return $moved;
    }

    /** JSON summary used by the shop / cart page scripts. */
    public function summary(): array
    {
        $this->lines = null;
        $subtotal = $this->subtotal();
        $fee = $this->lines()->isEmpty() ? 0 : (float) config('shop.delivery_fee');

        return [
            'count' => (int) $this->lines()->sum('quantity'),
            'items' => $this->lines()->count(),
            'subtotal' => $subtotal,
            'delivery_fee' => $fee,
            'total' => $subtotal + $fee,
            'formatted' => ['subtotal' => ks($subtotal), 'delivery_fee' => ks($fee), 'total' => ks($subtotal + $fee)],
            'count_label' => 'Subtotal ('.$this->lines()->sum('quantity').' '.($this->lines()->sum('quantity') == 1 ? 'item' : 'items').')',
        ];
    }

    private function guestRaw(): array
    {
        $raw = session(self::SESSION_KEY, []);

        return is_array($raw) ? array_filter(array_map('intval', $raw), fn ($q) => $q > 0) : [];
    }

    /** Other open tabs of this customer update their cart badge. */
    private function changed(User $user): void
    {
        Realtime::toUser($user->user_id, 'cart.updated', ['actor' => $user->user_id], 'cart');
    }
}
