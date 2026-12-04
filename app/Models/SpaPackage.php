<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Spa package. The description holds what is included, one item per line. */
class SpaPackage extends Model
{
    protected $table = 'spa_packages';
    public $timestamps = false;
    protected $primaryKey = 'spa_package_id';

    protected $fillable = ['name', 'description', 'price', 'duration_minutes', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bookingItems(): HasMany { return $this->hasMany(BookingItem::class, 'spa_package_id'); }

    /** Included items as a list (description lines). */
    public function inclusions(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->description))));
    }
}
