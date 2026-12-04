<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';
    public $timestamps = false;
    protected $primaryKey = 'order_status_history_id';

    protected $fillable = ['order_id', 'changed_by', 'status', 'note', 'changed_at'];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class, 'order_id'); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }

    /**
     * v2.2 fix: set the time in PHP (app timezone Asia/Yangon). The column default CURRENT_TIMESTAMP uses the
     * database server's clock zone (UTC on TiDB Cloud), which showed history times 6½ hours early.
     */
    protected static function booted(): void
    {
        static::creating(function ($row) {
            if (empty($row->changed_at)) $row->changed_at = now();
        });
    }
}
