<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Stand-alone spa add-on service (Nail & Paw Care, Teeth Cleaning …) – not tied to any package. */
class Service extends Model
{
    protected $table = 'services';
    public $timestamps = false;
    protected $primaryKey = 'service_id';

    protected $fillable = ['name', 'description', 'duration_minutes', 'price', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bookingItems(): HasMany { return $this->hasMany(BookingItem::class, 'service_id'); }
}
