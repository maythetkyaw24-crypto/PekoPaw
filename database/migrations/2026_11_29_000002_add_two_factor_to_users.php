<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v3: two-step sign-in (2FA) for admins – a 6-digit e-mail code. The code is stored hashed, never in plain text. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('two_factor_enabled')->default(true)->after('unlock_request_note');   // used for admins only
            $table->string('two_factor_code')->nullable()->after('two_factor_enabled');           // hash of the current code
            $table->timestamp('two_factor_expires_at')->nullable()->after('two_factor_code');
            $table->unsignedTinyInteger('two_factor_attempts')->default(0)->after('two_factor_expires_at');
            $table->timestamp('two_factor_sent_at')->nullable()->after('two_factor_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_enabled', 'two_factor_code', 'two_factor_expires_at', 'two_factor_attempts', 'two_factor_sent_at']);
        });
    }
};
