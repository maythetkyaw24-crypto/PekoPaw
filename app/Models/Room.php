<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    const STATUSES = ['available', 'occupied', 'cleaning', 'maintenance'];

    const PHOTO_DIR = 'images/rooms';

    protected $table = 'rooms';
    public $timestamps = false;
    protected $primaryKey = 'room_id';

    protected $fillable = ['room_type_id', 'room_number', 'status', 'description', 'image_url'];

    public function roomType(): BelongsTo { return $this->belongsTo(RoomType::class, 'room_type_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'room_id'); }

    public function hasPhoto(): bool
    {
        return (bool) $this->image_url || $this->bundledPhoto() !== null;
    }

    public function photoSrc(): string
    {
        if ($this->image_url) {
            return str_starts_with($this->image_url, 'http') ? $this->image_url : asset($this->image_url);
        }

        return asset($this->bundledPhoto() ?? 'images/product-placeholder.svg');
    }

    private function bundledPhoto(): ?string
    {
        $file = 'images/room-'.preg_replace('/\D/', '', $this->room_number).'.jpg';

        return is_file(public_path($file)) ? $file : null;
    }
}
