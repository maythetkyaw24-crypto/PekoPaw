<?php

namespace App\Http\Controllers;

use App\Models\AnimalCategory;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

/** Flowchart "Product shopping": View products → Display available product → Select product & quantity → Add to cart. */
class ShopController extends Controller
{
    /** Screen 05 – only available (in-stock) products are shown. */
    public function index(Request $request)
    {
        $products = Product::available()
            ->with('inventory', 'category', 'animalCategory')
            ->when($request->category, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->pet, fn ($q, $pet) => $q->where(fn ($w) => $w->whereHas('animalCategory', fn ($a) => $a->where('name', $pet))->orWhereNull('animal_category_id')))
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->min, fn ($q, $min) => $q->where('price', '>=', (float) $min))
            ->when($request->max, fn ($q, $max) => $q->where('price', '<=', (float) $max))
            ->when($request->sort === 'price_low', fn ($q) => $q->orderBy('price'))
            ->when($request->sort === 'price_high', fn ($q) => $q->orderByDesc('price'))
            ->when($request->sort === 'newest' || ! $request->sort, fn ($q) => $q->latest('product_id'))
            ->paginate(12)   // v3: 4 columns × 3 rows
            ->withQueryString();

        return view('shop.index', [
            'products' => $products,
            'categories' => ProductCategory::where('is_active', true)->withCount(['products' => fn ($q) => $q->available()])->orderBy('name')->get(),
            'animals' => AnimalCategory::orderBy('name')->get(),
            'totalAvailable' => Product::available()->count(),
        ]);
    }

    /** Screen 06 – size/quantity, add to cart or buy now. */
    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['inventory', 'category', 'animalCategory', 'reviews' => fn ($q) => $q->where('is_visible', true)->with('user')->latest()]);

        $reviewItem = null;
        if ($user = auth()->user()) {
            if (! $product->reviews()->where('user_id', $user->user_id)->exists()) {
                $reviewItem = OrderItem::where('product_id', $product->product_id)
                    ->whereHas('order', fn ($o) => $o->where('user_id', $user->user_id)->whereIn('order_status', ['delivered', 'completed']))
                    ->first();
            }
        }

        return view('shop.show', [
            'product' => $product,
            'reviewItem' => $reviewItem,
            'related' => Product::available()->with('inventory', 'category')
                ->where('product_category_id', $product->product_category_id)
                ->where('product_id', '!=', $product->product_id)->take(4)->get(),
        ]);
    }
}
