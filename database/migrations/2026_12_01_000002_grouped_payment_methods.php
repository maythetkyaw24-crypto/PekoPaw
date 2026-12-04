<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Grouped checkout (follows 2026_12_01_000001):
 *   Instant Online Payment        → "Online Payment Gateway" (card + wallets on the gateway page, auto-paid)
 *   Pay by Transfer & Upload Slip → KBZPay, WavePay, AYA Pay, Bank Transfer (slip + reference ID, admin approves)
 * The manual wallet rows are switched back on and "Bank Transfer (Manual Verification)" gets its plain name again.
 * Data only – no schema change. Old disabled rows (e.g. "Visa") stay disabled.
 */
return new class extends Migration
{
    const ORDER = ['KBZPay' => 1, 'WavePay' => 2, 'AYA Pay' => 3, 'Bank Transfer' => 4];

    public function up(): void
    {
        $now = now();

        DB::table('payment_methods')->where('type', 'online')
            ->whereIn('name', ['Online Payment (PekoPay / Stripe Gateway)', 'Card (Stripe)', 'PekoPay Online'])
            ->update(['name' => 'Online Payment Gateway', 'sort_order' => 0, 'updated_at' => $now]);

        DB::table('payment_methods')->where('type', 'manual')->where('name', 'Bank Transfer (Manual Verification)')
            ->update(['name' => 'Bank Transfer', 'updated_at' => $now]);

        foreach (self::ORDER as $name => $sort) {
            DB::table('payment_methods')->where('type', 'manual')->where('name', $name)
                ->update(['is_active' => true, 'sort_order' => $sort, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        $now = now();
        DB::table('payment_methods')->where('name', 'Online Payment Gateway')->update(['name' => 'Online Payment (PekoPay / Stripe Gateway)', 'updated_at' => $now]);
        DB::table('payment_methods')->where('type', 'manual')->where('name', 'Bank Transfer')->update(['name' => 'Bank Transfer (Manual Verification)', 'sort_order' => 1, 'updated_at' => $now]);
        DB::table('payment_methods')->where('type', 'manual')->whereIn('name', ['KBZPay', 'WavePay', 'AYA Pay'])->update(['is_active' => false, 'updated_at' => $now]);
    }
};
