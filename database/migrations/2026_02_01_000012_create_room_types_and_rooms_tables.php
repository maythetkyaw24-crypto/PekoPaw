<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->increments('room_type_id');
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->decimal('price_per_night', 10, 2);
            $table->unsignedSmallInteger('max_pets')->default(1);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->increments('room_id');
            $table->unsignedInteger('room_type_id');
            $table->string('room_number', 50)->unique();
            $table->enum('status', ['available', 'occupied', 'cleaning', 'maintenance'])->default('available');
            $table->text('description')->nullable();
            $table->foreign('room_type_id')->references('room_type_id')->on('room_types');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_types');
    }
};
