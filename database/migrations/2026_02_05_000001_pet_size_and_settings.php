<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v2.3
 *  - pets.size: Small / Medium / Large (chosen in the pet form instead of typing a weight).
 *    Existing pets get a size from their weight (under 10 kg small, 10–25 kg medium, over 25 kg large).
 *    The age is entered as years + months and stored in the existing date_of_birth column.
 *  - orders.receipt_reminded_at: when the customer was asked "Did your order arrive?" (sent once).
 *  - app_settings: small key / value table for admin settings (Admin → Orders → Automation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $t) {
            $t->enum('size', ['small', 'medium', 'large'])->nullable()->after('weight_kg');
        });
        DB::table('pets')->whereNotNull('weight_kg')->where('weight_kg', '<', 10)->update(['size' => 'small']);
        DB::table('pets')->where('weight_kg', '>=', 10)->where('weight_kg', '<=', 25)->update(['size' => 'medium']);
        DB::table('pets')->where('weight_kg', '>', 25)->update(['size' => 'large']);

        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('receipt_reminded_at')->nullable()->after('handed_over_by');
        });

        Schema::create('app_settings', function (Blueprint $t) {
            $t->string('key', 80)->primary();
            $t->text('value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('receipt_reminded_at'));
        Schema::table('pets', fn (Blueprint $t) => $t->dropColumn('size'));
    }
};
