<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /**
     * v2.2 delivery workflow (see App\Services\OrderWorkflow):
     * Pending → Confirmed (paid) → Processing → Ready for delivery → Handed over to delivery → Delivered → Completed,
     * plus Cancelled and Return requested → Returned. "packed" / "shipped" are legacy names kept for old rows.
     */
    const STATUSES = ['pending', 'confirmed', 'processing', 'ready_for_delivery', 'handed_over', 'delivered', 'return_requested', 'returned', 'completed', 'cancelled'];
    /** The normal path, in order (progress bars on the admin and customer pages). */
    const FLOW = ['pending', 'confirmed', 'processing', 'ready_for_delivery', 'handed_over', 'delivered', 'completed'];
    const PAYMENT_STATUSES = ['unpaid', 'pending', 'paid', 'failed', 'refunded'];

    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    protected $fillable = ['user_id', 'address_id', 'recipient_name', 'delivery_phone', 'delivery_address', 'subtotal', 'delivery_fee', 'discount', 'total_amount', 'payment_status', 'order_status', 'tracking_number', 'customer_note', 'delivered_at',
        'delivery_provider', 'handed_over_at', 'handed_over_by', 'delivery_note', 'receipt_reminded_at'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'delivered_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'receipt_reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function address(): BelongsTo { return $this->belongsTo(Address::class, 'address_id'); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class, 'order_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('changed_at'); }
    public function handedOverBy(): BelongsTo { return $this->belongsTo(User::class, 'handed_over_by'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'order_id'); }
    public function code(): string { return '#PP'.str_pad((string) $this->order_id, 6, '0', STR_PAD_LEFT); }
    public function invoiceNo(): string { return '#INV-'.$this->created_at->format('ymd').str_pad((string) $this->order_id, 4, '0', STR_PAD_LEFT); }
    public function receiptNo(): string { return '#RC-'.$this->created_at->format('ymd').str_pad((string) $this->order_id, 4, '0', STR_PAD_LEFT); }

    /** Status with legacy names mapped to the v2.2 names (packed → ready_for_delivery, shipped → handed_over). */
    public function stage(): string
    {
        return ['packed' => 'ready_for_delivery', 'shipped' => 'handed_over'][$this->order_status] ?? $this->order_status;
    }

    public function hasDeliveryInfo(): bool
    {
        return (bool) ($this->delivery_provider || $this->tracking_number || $this->handed_over_at);
    }

    /** Change the status and write a status history row in one step. */
    public function moveTo(string $status, ?int $by = null, ?string $note = null, array $extra = []): void
    {
        $this->update(['order_status' => $status] + $extra);
        $this->statusHistory()->create(['status' => $status, 'changed_by' => $by, 'note' => $note]);
    }
}
