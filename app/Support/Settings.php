<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v2.3 – admin-editable settings (table app_settings), cached so reading them costs no query.
 *
 * Order automation (Admin → Orders → Automation):
 *   auto_process_on_paid    Paid order goes straight to "Processing" (no "Start processing" click)
 *   handover_from_processing  "Hand over to delivery" is offered while Processing (skips "Mark ready")
 *   remind_receipt_days      Ask the customer "Did your order arrive?" N days after handover (0 = off)
 *   auto_deliver_days        Mark delivered N days after handover if the customer did not confirm (0 = off)
 *   auto_complete_days       Complete N days after delivery when no return was asked for (0 = off)
 */
class Settings
{
    const CACHE_KEY = 'app_settings';

    const DEFAULTS = [
        'auto_process_on_paid' => true,
        'handover_from_processing' => true,
        'remind_receipt_days' => 2,
        'auto_deliver_days' => 0,
        'auto_complete_days' => 7,
    ];

    /** Defaults; auto_complete_days keeps following .env ORDER_AUTO_COMPLETE_DAYS until an admin saves it here. */
    public static function defaults(): array
    {
        return ['auto_complete_days' => (int) config('shop.auto_complete_days', 7)] + self::DEFAULTS;
    }

    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                if (! Schema::hasTable('app_settings')) return [];
                return DB::table('app_settings')->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all();
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge(self::defaults(), array_intersect_key($stored, self::DEFAULTS));
    }

    public static function get(string $key)
    {
        return self::all()[$key] ?? null;
    }

    public static function days(string $key): int
    {
        return max(0, (int) self::get($key));
    }

    public static function set(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            DB::table('app_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now()]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
