<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per Sabbath (Saturday) on the offering calendar.
        Schema::create('offerings', function (Blueprint $table) {
            $table->id();
            $table->date('sabbath_date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        // Admin-managed default locations (one column each on the schedule).
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('state', 2);
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('timezone');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(true);
            $table->timestamps();
        });

        // US ZIP code centroids (imported with `php artisan zips:import`).
        Schema::create('zip_codes', function (Blueprint $table) {
            $table->string('zip', 5)->primary();
            $table->string('city');
            $table->string('state', 2);
            $table->string('county')->nullable();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('timezone');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('zip_codes');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('offerings');
    }
};
