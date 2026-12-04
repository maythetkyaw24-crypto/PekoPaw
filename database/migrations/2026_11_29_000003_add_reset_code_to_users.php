<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v3: forgot password – the e-mail has a reset link AND a 6-digit code. The code is stored hashed only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('reset_code')->nullable()->after('two_factor_sent_at');
            $table->timestamp('reset_code_expires_at')->nullable()->after('reset_code');
            $table->unsignedTinyInteger('reset_code_attempts')->default(0)->after('reset_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reset_code', 'reset_code_expires_at', 'reset_code_attempts']);
        });
    }
};
