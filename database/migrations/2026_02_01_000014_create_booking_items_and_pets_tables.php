<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_items', function (Blueprint $table) {
            $table->bigIncrements('booking_item_id');
            $table->unsignedBigInteger('booking_id');
            $table->enum('item_type', ['package', 'service']);
            $table->unsignedInteger('spa_package_id')->nullable();
            $table->unsignedInteger('service_id')->nullable();
            $table->string('item_name', 150);
            $table->unsignedSmallInteger('duration_minutes')->default(0);
            $table->decimal('price', 10, 2);
            $table->foreign('booking_id')->references('booking_id')->on('bookings')->cascadeOnDelete();
            $table->foreign('spa_package_id')->references('spa_package_id')->on('spa_packages')->nullOnDelete();
            $table->foreign('service_id')->references('service_id')->on('services')->nullOnDelete();
        });

        Schema::create('booking_pets', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('pet_id');
            $table->primary(['booking_id', 'pet_id']);
            $table->foreign('booking_id')->references('booking_id')->on('bookings')->cascadeOnDelete();
            $table->foreign('pet_id')->references('pet_id')->on('pets')->cascadeOnDelete();
        });

        Schema::create('booking_status_history', function (Blueprint $table) {
            $table->bigIncrements('booking_status_history_id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->string('status', 30);
            $table->string('note', 500)->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->foreign('booking_id')->references('booking_id')->on('bookings')->cascadeOnDelete();
            $table->foreign('changed_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_history');
        Schema::dropIfExists('booking_pets');
        Schema::dropIfExists('booking_items');
    }
};
