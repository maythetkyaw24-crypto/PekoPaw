<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $table = 'inventories';
    public $timestamps = false;
    protected $primaryKey = 'inventory_id';

    protected $fillable = ['product_id', 'stock_quantity', 'reorder_level'];

    protected function casts(): array
    {
        return [
            'last_updated' => 'datetime',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_id'); }
    public function isLow(): bool { return $this->stock_quantity <= $this->reorder_level; }
}
