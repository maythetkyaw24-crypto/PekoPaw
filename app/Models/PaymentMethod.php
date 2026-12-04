<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A way to pay that the admin manages (Admin → Payment methods).
 *  manual → show the QR code / account; the customer pays in their app and submits the transaction ID; admin verifies.
 *  online → card payment through the online gateway (Stripe Checkout when PAYMENT_DRIVER=stripe) – confirmed automatically.
 */
class PaymentMethod extends Model
{
    const TYPES = ['manual' => 'Scan QR / transfer – admin verifies', 'online' => 'Online card gateway – paid instantly'];

    /**
     * 2-tier hybrid payments:
     *   online → ONE "Online Payment" method; card AND mobile wallets (KBZPay, WavePay, AYA Pay) are chosen on the
     *            gateway's own page and confirmed instantly.
     *   manual → Bank transfer: customer uploads the slip + Slip ID, admin approves / rejects.
     */
    public static function types(): array
    {
        return ['online' => 'Instant online (gateway)', 'manual' => 'Transfer & upload slip'];
    }

    /** Which gateway an online method uses (admin labels). */
    public static function onlineLabel(): string
    {
        return match (config('payments.driver')) {
            'stripe' => 'Stripe (Visa / Mastercard)',
            'sandbox' => 'PekoPay Sandbox (card & wallets)',
            default => 'Demo gateway',
        };
    }

    /** Short description under the method name at checkout / deposit. */
    public function customerSubtitle(): string
    {
        if ($this->isManual()) {
            return str_contains(strtolower($this->name), 'bank')
                ? 'Transfer to our bank account, then upload your slip'
                : 'Scan our QR in your '.$this->name.' app, then upload your slip';
        }

        return config('payments.driver') === 'stripe'
            ? 'Visa or Mastercard · paid on a secure page'   // Stripe has no Myanmar wallets
            : 'Card, KBZPay, WavePay or AYA Pay · paid on a secure page';
    }

    protected $table = 'payment_methods';
    protected $primaryKey = 'payment_method_id';

    protected $fillable = ['name', 'type', 'account_name', 'account_number', 'instructions', 'qr_image', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function payments(): HasMany { return $this->hasMany(Payment::class, 'payment_method_id'); }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function isManual(): bool { return $this->type === 'manual'; }

    public function hasQr(): bool
    {
        return $this->qr_image && Storage::disk('public')->exists($this->qr_image);
    }

    /** Served through a route, so it works without `php artisan storage:link`. The ?v= busts the browser cache after a new upload. */
    public function qrUrl(): ?string
    {
        return $this->hasQr() ? route('payment-methods.qr', ['paymentMethod' => $this, 'v' => $this->updated_at?->timestamp]) : null;
    }

    /** Short badge text for the method logo (e.g. "KBZ", "WAVE"). */
    public function badge(): string
    {
        $words = preg_split('/\s+/', trim($this->name));
        return strtoupper(count($words) > 1 ? mb_substr($words[0], 0, 4) : mb_substr($this->name, 0, 4));
    }

    public function instructionLines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->instructions))));
    }
}
