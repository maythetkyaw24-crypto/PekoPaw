<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnimalCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Flowchart 1 – Product & Inventory Management
 * Open Product Management → Select Product Category → View Product List → Choose Action (Add / Edit / Delete)
 * Add/Edit: details → image → price & stock → Data valid? → Save Product → Update Stock → Stock low? → Low stock alert → Save → Success
 * Delete: select → Confirm delete? → Delete Product → Success
 */
class ProductController extends Controller
{
    /** Step 1–2: choose a category (cards), then see its product list. */
    public function index(Request $request)
    {
        $categories = ProductCategory::withCount('products')
            ->withCount(['products as low_count' => fn ($q) => $q->whereHas('inventory', fn ($i) => $i->whereColumn('stock_quantity', '<=', 'reorder_level'))])
            ->orderBy('name')->get();

        $category = $request->category ? $categories->firstWhere('product_category_id', (int) $request->category) : null;

        $products = Product::with('category', 'animalCategory', 'inventory')
            ->when($category, fn ($q) => $q->where('product_category_id', $category->product_category_id))
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('sku', 'like', "%$t%")))
            ->when($request->stock === 'low', fn ($q) => $q->whereHas('inventory', fn ($i) => $i->whereColumn('stock_quantity', '<=', 'reorder_level')->where('stock_quantity', '>', 0)))
            ->when($request->stock === 'out', fn ($q) => $q->where(fn ($w) => $w->whereDoesntHave('inventory')->orWhereHas('inventory', fn ($i) => $i->where('stock_quantity', '<=', 0))))
            ->latest('product_id')->paginate(15)->withQueryString();

        $totals = DB::table('products')
            ->leftJoin('inventories', 'inventories.product_id', '=', 'products.product_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN products.is_active = 1 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN COALESCE(inventories.stock_quantity, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN inventories.stock_quantity > 0 AND inventories.stock_quantity <= inventories.reorder_level THEN 1 ELSE 0 END) as low')
            ->selectRaw('SUM(products.price * COALESCE(inventories.stock_quantity, 0)) as value')
            ->first();

        $stats = [
            'total' => (int) $totals->total,
            'active' => (int) $totals->active,
            'low' => (int) $totals->low,
            'out' => (int) $totals->out_of_stock,
            'value' => (float) $totals->value,
        ];

        return view('admin.products.index', compact('categories', 'category', 'products', 'stats'));
    }

    public function create(Request $request)
    {
        return view('admin.products.form', $this->formData(new Product([
            'is_active' => true,
            'product_category_id' => $request->category,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);   // "Data valid?" – No → back with error messages (re-enter)

        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($this->productFields($request, $data));          // Save Product
            $product->inventory()->create([                                            // Update Stock Quantity
                'stock_quantity' => $data['stock_quantity'],
                'reorder_level' => $data['reorder_level'],
            ]);

            return $product;
        });

        return $this->saved($product, 'Product added successfully.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', $this->formData($product->load('inventory')));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        DB::transaction(function () use ($request, $data, $product) {
            $product->update($this->productFields($request, $data, $product));
            $product->inventory()->updateOrCreate([], [
                'stock_quantity' => $data['stock_quantity'],
                'reorder_level' => $data['reorder_level'],
            ]);
        });

        return $this->saved($product, 'Product updated successfully.');
    }

    /** Delete step 1: "Confirm Delete?" page. */
    public function confirmDelete(Product $product)
    {
        return view('admin.products.delete', [
            'product' => $product->load('category', 'inventory')->loadCount('reviews'),
            'soldCount' => \App\Models\OrderItem::where('product_id', $product->product_id)->sum('quantity'),
        ]);
    }

    /**
     * Delete step 2: Yes → the product is NOT removed from the database – it is switched to "Hidden" (is_active = false).
     * Customers no longer see it (shop, search, cart and checkout skip hidden products), while its stock record,
     * reviews, image and past orders stay intact. Edit the product and tick "Show in shop" to bring it back.
     */
    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);

        return redirect()->route('admin.products.index', ['category' => $product->product_category_id])
            ->with('success', "{$product->name} was removed from the shop (status: Hidden). It is kept in the database – edit it to show it again.");
    }

    /** Stock low? → Set low stock alert, then Show Success Message. */
    private function saved(Product $product, string $message)
    {
        $product->load('inventory');
        $redirect = redirect()->route('admin.products.index', ['category' => $product->product_category_id])->with('success', $message);

        if ($product->inventory->isLow()) {
            $redirect->with('warning', "Low stock alert: {$product->name} has only {$product->inventory->stock_quantity} left (reorder level {$product->inventory->reorder_level}).");
        }

        return $redirect;
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => ProductCategory::orderBy('name')->get(),
            'animals' => AnimalCategory::orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product?->product_id, 'product_id')],
            'product_category_id' => ['required', 'exists:product_categories,product_category_id'],
            'animal_category_id' => ['nullable', 'exists:animal_categories,animal_category_id'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => [$product ? 'nullable' : 'nullable', 'image', 'max:4096'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function productFields(Request $request, array $data, ?Product $product = null): array
    {
        $fields = collect($data)->only(['name', 'sku', 'product_category_id', 'animal_category_id', 'price', 'description'])->all();
        $fields['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {                                              // Upload Product Image
            if ($product?->image_url && ! str_starts_with($product->image_url, 'http')) {
                Storage::disk('public')->delete($product->image_url);
            }
            $fields['image_url'] = $request->file('image')->store('products', 'public');
        }

        return $fields;
    }
}
