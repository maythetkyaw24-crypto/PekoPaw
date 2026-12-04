<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Two roles only: "user" (customer) and "admin".
 * Password reset uses Laravel's built-in broker (CanResetPassword comes with Authenticatable).
 */
class User extends Authenticatable
{
    use Notifiable;

    const ROLES = ['user', 'admin'];

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    const AVATAR_DIR = 'images/avatars';

    protected $fillable = ['name', 'email', 'password', 'phone', 'role', 'is_active', 'avatar_path',
        'last_login_at', 'last_login_ip', 'previous_login_at', 'previous_login_ip',
        'failed_login_attempts', 'locked_until', 'unlock_requested_at', 'unlock_request_note'];

    protected $hidden = ['password', 'remember_token', 'two_factor_code', 'reset_code'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'unlock_requested_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_expires_at' => 'datetime',
            'two_factor_sent_at' => 'datetime',
            'two_factor_attempts' => 'integer',
            'reset_code_expires_at' => 'datetime',
            'reset_code_attempts' => 'integer',
            'last_login_at' => 'datetime',
            'previous_login_at' => 'datetime',
        ];
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path && is_file(public_path($this->avatar_path)) ? asset($this->avatar_path) : null;
    }

    public function initial(): string
    {
        return strtoupper(mb_substr((string) $this->name, 0, 1));
    }

    public function pets(): HasMany { return $this->hasMany(Pet::class, 'user_id'); }
    public function addresses(): HasMany { return $this->hasMany(Address::class, 'user_id'); }
    public function cart(): HasOne { return $this->hasOne(Cart::class, 'user_id'); }
    public function orders(): HasMany { return $this->hasMany(Order::class, 'user_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'user_id'); }
    public function reviews(): HasMany { return $this->hasMany(ProductReview::class, 'user_id'); }

    public function isAdmin(): bool { return $this->role === 'admin'; }

    // ---- v3 sign-in lock (3 wrong passwords → locked) ----

    /** Locked right now (the lock ends by itself at locked_until). */
    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Whole minutes until the lock ends (at least 1 while locked). */
    public function lockMinutesLeft(): int
    {
        return $this->isLocked() ? max(1, (int) ceil(now()->diffInSeconds($this->locked_until, true) / 60)) : 0;
    }

    /** Clear the lock, the wrong-password counter and any open unlock request. */
    public function clearLock(): void
    {
        $this->forceFill(['failed_login_attempts' => 0, 'locked_until' => null,
            'unlock_requested_at' => null, 'unlock_request_note' => null])->save();
    }

    // ---- v3 two-step sign-in (2FA) for admins ----

    /** This account must enter an e-mailed code after the password. */
    public function needsTwoFactor(): bool
    {
        return $this->isAdmin() && $this->two_factor_enabled && config('shop.security.admin_two_factor', true);
    }

    /** Make a new 6-digit code, store only its hash, and return the plain code (to e-mail it). */
    public function newTwoFactorCode(): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->forceFill([
            'two_factor_code' => \Illuminate\Support\Facades\Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes((int) config('shop.security.two_factor_minutes', 10)),
            'two_factor_attempts' => 0,
            'two_factor_sent_at' => now(),
        ])->save();

        return $code;
    }

    /** Forget the current code (used, cancelled or too many wrong tries). */
    public function clearTwoFactorCode(): void
    {
        $this->forceFill(['two_factor_code' => null, 'two_factor_expires_at' => null, 'two_factor_attempts' => 0])->save();
    }

    // ---- v3 forgot password: 6-digit code (sent together with the reset link) ----

    /** Make a new 6-digit reset code, store only its hash, and return the plain code (to e-mail it). */
    public function newResetCode(): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->forceFill([
            'reset_code' => \Illuminate\Support\Facades\Hash::make($code),
            'reset_code_expires_at' => now()->addMinutes((int) config('shop.security.reset_code_minutes', 15)),
            'reset_code_attempts' => 0,
        ])->save();

        return $code;
    }

    /** Forget the reset code (used, cancelled or too many wrong tries). */
    public function clearResetCode(): void
    {
        $this->forceFill(['reset_code' => null, 'reset_code_expires_at' => null, 'reset_code_attempts' => 0])->save();
    }

    /** v3: every password change (forgot password, profile, admin profile) e-mails the owner a "password changed" notice. */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if (! $user->wasChanged('password')) {
                return;
            }
            try {
                $user->notify(new \App\Notifications\PasswordChanged(request()?->ip()));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Password-changed e-mail failed for user '.$user->user_id.': '.$e->getMessage());
            }
        });
    }
}
