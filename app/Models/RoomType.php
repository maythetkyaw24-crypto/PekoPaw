<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    protected $table = 'room_types';
    public $timestamps = false;
    protected $primaryKey = 'room_type_id';

    protected $fillable = ['name', 'description', 'price_per_night', 'max_pets', 'is_active'];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function rooms(): HasMany { return $this->hasMany(Room::class, 'room_type_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'room_type_id'); }
}
