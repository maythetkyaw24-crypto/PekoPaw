<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $table = 'order_items';
    public $timestamps = false;
    protected $primaryKey = 'order_item_id';

    protected $fillable = ['order_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'line_total'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class, 'order_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_id'); }
    public function review(): HasOne { return $this->hasOne(ProductReview::class, 'order_item_id'); }
}
