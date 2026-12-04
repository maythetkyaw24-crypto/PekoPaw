<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Spa packages (Fresh & Clean, Full Grooming, Royal Pamper …)
        Schema::create('spa_packages', function (Blueprint $table) {
            $table->increments('spa_package_id');
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();            // one included item per line
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_active')->default(true);
        });

        // Stand-alone add-on services (no link to a package – chosen freely on top of any package)
        Schema::create('services', function (Blueprint $table) {
            $table->increments('service_id');
            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('spa_packages');
    }
};
