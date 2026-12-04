<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * One table for spa and hotel bookings (no slot tables – availability is computed from overlapping bookings).
         *  spa   → spa_date + spa_start_time + spa_end_time are set, every hotel column is NULL
         *  hotel → room_type_id + hotel_checkin_date + hotel_checkout_date are set (room_id at check-in), every spa column is NULL
         */
        Schema::create('bookings', function (Blueprint $table) {
            $table->bigIncrements('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('pet_id');                    // main pet (all pets are in booking_pets)
            $table->enum('booking_type', ['spa', 'hotel']);

            // Spa interval
            $table->date('spa_date')->nullable();
            $table->time('spa_start_time')->nullable();
            $table->time('spa_end_time')->nullable();

            // Hotel interval
            $table->unsignedInteger('room_type_id')->nullable();
            $table->unsignedInteger('room_id')->nullable();          // assigned at physical check-in
            $table->date('hotel_checkin_date')->nullable();
            $table->date('hotel_checkout_date')->nullable();

            $table->unsignedBigInteger('handled_by')->nullable();    // admin who checked the pet in
            $table->string('token', 64)->unique();
            $table->enum('token_status', ['active', 'used', 'expired', 'cancelled'])->default('active');
            $table->decimal('total_amount', 10, 2);
            $table->enum('booking_status', ['pending', 'confirmed', 'checked_in', 'service_finished', 'completed', 'cancelled'])->default('pending');
            $table->text('customer_note')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('pet_id')->references('pet_id')->on('pets');
            $table->foreign('room_type_id')->references('room_type_id')->on('room_types');
            $table->foreign('room_id')->references('room_id')->on('rooms');
            $table->foreign('handled_by')->references('user_id')->on('users')->nullOnDelete();

            $table->index(['booking_type', 'spa_date', 'booking_status'], 'bookings_spa_overlap_index');
            $table->index(['room_type_id', 'hotel_checkin_date', 'hotel_checkout_date'], 'bookings_hotel_overlap_index');
            $table->index(['booking_status', 'created_at']);
        });

        // Strict null hygiene (MySQL 8.0.16+ / TiDB with tidb_enable_check_constraint). The Booking model enforces the same rule.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(<<<'SQL'
                ALTER TABLE bookings ADD CONSTRAINT bookings_interval_check CHECK (
                    (booking_type = 'spa' AND spa_date IS NOT NULL AND spa_start_time IS NOT NULL AND spa_end_time IS NOT NULL
                        AND spa_end_time > spa_start_time
                        AND room_type_id IS NULL AND room_id IS NULL AND hotel_checkin_date IS NULL AND hotel_checkout_date IS NULL)
                 OR (booking_type = 'hotel' AND room_type_id IS NOT NULL AND hotel_checkin_date IS NOT NULL AND hotel_checkout_date IS NOT NULL
                        AND hotel_checkout_date > hotel_checkin_date
                        AND spa_date IS NULL AND spa_start_time IS NULL AND spa_end_time IS NULL)
                )
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
