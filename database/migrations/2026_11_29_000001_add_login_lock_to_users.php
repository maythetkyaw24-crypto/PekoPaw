<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v3: lock an account after 3 wrong passwords (config/shop.php → security) + "ask admin to unlock" requests. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('is_active');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->timestamp('unlock_requested_at')->nullable()->after('locked_until');
            $table->string('unlock_request_note', 500)->nullable()->after('unlock_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['failed_login_attempts', 'locked_until', 'unlock_requested_at', 'unlock_request_note']);
        });
    }
};
