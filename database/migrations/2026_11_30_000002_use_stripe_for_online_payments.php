<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Stripe replaces PekoPay Sandbox for now: the online method is shown as "Card (Stripe)". */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('payment_methods')->where('name', 'Card (Stripe)')->exists()) return;
        DB::table('payment_methods')->where('name', 'PekoPay Online')->update([
            'name' => 'Card (Stripe)',
            'instructions' => 'Pay by Visa, Mastercard or another card on Stripe\'s secure page – confirmed instantly.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('name', 'Card (Stripe)')->update([
            'name' => 'PekoPay Online',
            'instructions' => 'Pay online with a card, KBZPay, WavePay or AYA Pay on the secure PekoPay page – confirmed instantly. (Sandbox: no real money.)',
            'updated_at' => now(),
        ]);
    }
};
