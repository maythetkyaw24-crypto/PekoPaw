<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $table = 'cart_items';
    public $timestamps = false;
    protected $primaryKey = 'cart_item_id';

    protected $fillable = ['cart_id', 'product_id', 'quantity'];

    protected function casts(): array
    {
        return [
            'added_at' => 'datetime',
        ];
    }

    public function cart(): BelongsTo { return $this->belongsTo(Cart::class, 'cart_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_id'); }

    /**
     * v2.2 fix: set the time in PHP (app timezone Asia/Yangon). The column default CURRENT_TIMESTAMP uses the
     * database server's clock zone (UTC on TiDB Cloud), which showed history times 6½ hours early.
     */
    protected static function booted(): void
    {
        static::creating(function ($row) {
            if (empty($row->added_at)) $row->added_at = now();
        });
    }
}
