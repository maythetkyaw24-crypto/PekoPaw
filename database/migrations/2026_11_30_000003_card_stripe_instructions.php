<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Removes the "(Test mode: no real money.)" note from the Card (Stripe) method text. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('payment_methods')->where('name', 'Card (Stripe)')->update([
            'instructions' => 'Pay by Visa, Mastercard or another card on Stripe\'s secure page – confirmed instantly.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void {}
};
