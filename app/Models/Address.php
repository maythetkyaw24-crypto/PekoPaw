<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $table = 'addresses';
    const UPDATED_AT = null;
    protected $primaryKey = 'address_id';

    protected $fillable = ['user_id', 'recipient_name', 'phone', 'street_address', 'township', 'city', 'postal_code', 'is_default'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function fullAddress(): string
    {
        return trim($this->street_address.', '.$this->township.', '.$this->city.' '.($this->postal_code ?? ''));
    }
}
