<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment methods managed by the admin (KBZPay, WavePay, Bank Transfer …) with an optional QR code image.
 *   type = manual → customer scans the QR / transfers, then submits the transaction ID (+ screenshot); admin verifies.
 *   type = online → instant card gateway (mock), paid at once.
 * payments.payment_method keeps the method NAME as a snapshot; payment_method_id links the live method.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->increments('payment_method_id');
            $table->string('name', 50)->unique();
            $table->enum('type', ['manual', 'online'])->default('manual');
            $table->string('account_name', 100)->nullable();
            $table->string('account_number', 50)->nullable();
            $table->text('instructions')->nullable();
            $table->string('qr_image', 255)->nullable();          // path on the "public" disk, e.g. payment-qr/kbzpay.png
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('payment_method_id')->nullable()->after('payment_method');
            $table->dateTime('submitted_at')->nullable()->after('receipt_image');   // customer said "I have paid" (manual methods)
            $table->foreign('payment_method_id')->references('payment_method_id')->on('payment_methods')->nullOnDelete();
        });

        // Starter methods (the QR images ship in storage/app/public/payment-qr – replace them in Admin → Payment methods).
        $now = now();
        DB::table('payment_methods')->insert([
            ['name' => 'KBZPay', 'type' => 'manual', 'account_name' => 'Peko Paw Pet Care', 'account_number' => '09777123456',
             'instructions' => "Open KBZPay → Scan → scan this QR.\nPay the exact amount and write your order / booking number in the note.", 'qr_image' => 'payment-qr/kbzpay.png', 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'WavePay', 'type' => 'manual', 'account_name' => 'Peko Paw Pet Care', 'account_number' => '09777123456',
             'instructions' => "Open WavePay → Scan & Pay → scan this QR.\nPay the exact amount and keep the transaction ID.", 'qr_image' => 'payment-qr/wavepay.png', 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'AYA Pay', 'type' => 'manual', 'account_name' => 'Peko Paw Pet Care', 'account_number' => '09777123456',
             'instructions' => "Open AYA Pay → Scan QR → scan this code.\nPay the exact amount and keep the transaction ID.", 'qr_image' => 'payment-qr/ayapay.png', 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bank Transfer', 'type' => 'manual', 'account_name' => 'Peko Paw Co., Ltd. (KBZ Bank)', 'account_number' => '0271 0010 2345 6789',
             'instructions' => "Scan the QR in your bank app or transfer to the account above.\nUse your order / booking number as the reference.", 'qr_image' => 'payment-qr/bank-transfer.png', 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Visa', 'type' => 'online', 'account_name' => null, 'account_number' => null,
             'instructions' => 'Credit or debit card through the secure (mock) card gateway – paid instantly.', 'qr_image' => null, 'is_active' => true, 'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn(['payment_method_id', 'submitted_at']);
        });
        Schema::dropIfExists('payment_methods');
    }
};
