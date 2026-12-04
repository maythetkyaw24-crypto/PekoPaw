<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'product_id';

    protected $fillable = ['product_category_id', 'animal_category_id', 'name', 'sku', 'description', 'price', 'image_url', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
    public function animalCategory(): BelongsTo { return $this->belongsTo(AnimalCategory::class, 'animal_category_id'); }
    public function inventory(): HasOne { return $this->hasOne(Inventory::class, 'product_id'); }
    public function reviews(): HasMany { return $this->hasMany(ProductReview::class, 'product_id'); }

    /** Only active products that are in stock (the shop shows in-stock items only). */
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('is_active', true)->whereHas('inventory', fn ($i) => $i->where('stock_quantity', '>', 0));
    }

    public function imageSrc(): string
    {
        if (! $this->image_url) return asset('images/product-placeholder.svg');
        return str_starts_with($this->image_url, 'http') ? $this->image_url : asset('storage/'.$this->image_url);
    }
}
