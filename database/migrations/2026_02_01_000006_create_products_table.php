<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('product_id');
            $table->unsignedInteger('product_category_id');
            $table->unsignedInteger('animal_category_id')->nullable();
            $table->string('name', 150);
            $table->string('sku', 80)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('image_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('product_category_id')->references('product_category_id')->on('product_categories');
            $table->foreign('animal_category_id')->references('animal_category_id')->on('animal_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
