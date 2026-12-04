<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2-tier hybrid payments – checkout shows exactly two options:
 *   1. "Online Payment (PekoPay / Stripe Gateway)" – card AND mobile wallets (KBZPay, WavePay, AYA Pay) are chosen on
 *      the gateway's own page and confirmed instantly.
 *   2. "Bank Transfer (Manual Verification)" – slip ID + slip image, admin approves / rejects.
 *
 * The old manual KBZPay / WavePay / AYA Pay rows duplicated the wallets inside the gateway, so they are DISABLED
 * (not deleted): their past payments and any slips still waiting stay visible and can be approved in Admin → Payments.
 * Data only – no schema change.
 */
return new class extends Migration
{
    const ONLINE = 'Online Payment (PekoPay / Stripe Gateway)';
    const BANK = 'Bank Transfer (Manual Verification)';
    const WALLETS = ['KBZPay', 'WavePay', 'AYA Pay'];

    public function up(): void
    {
        $now = now();

        // 1. The online gateway method (named "Card (Stripe)" or "PekoPay Online" by earlier migrations).
        $online = DB::table('payment_methods')->whereIn('name', [self::ONLINE, 'Card (Stripe)', 'PekoPay Online'])
            ->where('type', 'online')->orderByDesc('is_active')->first();
        if ($online) {
            DB::table('payment_methods')->where('payment_method_id', $online->payment_method_id)->update([
                'name' => self::ONLINE, 'is_active' => true, 'sort_order' => 0, 'updated_at' => $now,
                'instructions' => 'Continue to the secure payment page and choose Card or your mobile wallet (KBZPay, WavePay or AYA Pay). Your payment is confirmed instantly.',
            ]);
        }

        // 2. Bank transfer = the only manual (slip upload) method.
        $bank = DB::table('payment_methods')->whereIn('name', [self::BANK, 'Bank Transfer'])->where('type', 'manual')->first();
        if ($bank) {
            DB::table('payment_methods')->where('payment_method_id', $bank->payment_method_id)->update([
                'name' => self::BANK, 'is_active' => true, 'sort_order' => 1, 'updated_at' => $now,
                'instructions' => "Transfer the exact amount to the bank account above.\nWrite your order or booking code in the transfer note.\nEnter the Slip ID and upload a photo of your slip below.",
            ]);
        }

        // 3. Manual wallet rows are now handled inside the online gateway → hide them from customers.
        DB::table('payment_methods')->where('type', 'manual')->whereIn('name', self::WALLETS)
            ->update(['is_active' => false, 'updated_at' => $now]);
    }

    public function down(): void
    {
        $now = now();
        DB::table('payment_methods')->where('name', self::ONLINE)->update([
            'name' => 'Card (Stripe)', 'updated_at' => $now,
            'instructions' => 'Pay by Visa, Mastercard or another card on Stripe\'s secure page – confirmed instantly.',
        ]);
        DB::table('payment_methods')->where('name', self::BANK)->update(['name' => 'Bank Transfer', 'sort_order' => 4, 'updated_at' => $now]);
        DB::table('payment_methods')->where('type', 'manual')->whereIn('name', self::WALLETS)->update(['is_active' => true, 'updated_at' => $now]);
    }
};
