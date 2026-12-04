<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->bigIncrements('pet_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('animal_category_id');
            $table->string('name', 100);
            $table->string('breed', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'unknown'])->default('unknown');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->text('medical_notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('animal_category_id')->references('animal_category_id')->on('animal_categories');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
