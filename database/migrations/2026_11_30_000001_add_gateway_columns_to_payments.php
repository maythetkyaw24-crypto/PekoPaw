<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Online payment gateway (PekoPay Sandbox now, a real gateway later).
 *  payments.gateway_reference → the gateway's own checkout / transaction ID
 *  payments.gateway_payload   → the last verified webhook / status reply (kept for checking problems)
 * Also adds the "PekoPay Online" method (type online): card, KBZPay, WavePay and AYA Pay on one hosted page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_reference', 255)->nullable()->after('transaction_reference');
            $table->json('gateway_payload')->nullable()->after('gateway_reference');
            $table->index('gateway_reference');
        });

        if (! DB::table('payment_methods')->where('name', 'PekoPay Online')->exists()) {
            $now = now();
            DB::table('payment_methods')->insert([
                'name' => 'PekoPay Online', 'type' => 'online', 'account_name' => null, 'account_number' => null,
                'instructions' => 'Pay online with a card, KBZPay, WavePay or AYA Pay on the secure PekoPay page – confirmed instantly. (Sandbox: no real money.)',
                'qr_image' => null, 'is_active' => true, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['gateway_reference']);
            $table->dropColumn(['gateway_reference', 'gateway_payload']);
        });
        DB::table('payment_methods')->where('name', 'PekoPay Online')->whereNotExists(
            fn ($q) => $q->from('payments')->whereColumn('payments.payment_method_id', 'payment_methods.payment_method_id')
        )->delete();
    }
};
