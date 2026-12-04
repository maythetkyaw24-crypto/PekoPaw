<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $table = 'carts';
    protected $primaryKey = 'cart_id';

    protected $fillable = ['user_id'];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function items(): HasMany { return $this->hasMany(CartItem::class, 'cart_id'); }
    public function subtotal(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->product->price);
    }
}
