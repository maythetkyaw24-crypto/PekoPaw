<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One package or add-on service inside a spa booking (name & price snapshot). */
class BookingItem extends Model
{
    protected $table = 'booking_items';
    public $timestamps = false;
    protected $primaryKey = 'booking_item_id';

    protected $fillable = ['booking_id', 'item_type', 'spa_package_id', 'service_id', 'item_name', 'duration_minutes', 'price'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class, 'booking_id'); }
    public function package(): BelongsTo { return $this->belongsTo(SpaPackage::class, 'spa_package_id'); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class, 'service_id'); }
}
