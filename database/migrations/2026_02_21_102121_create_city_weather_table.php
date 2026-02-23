<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         Schema::create('city_weather', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('name');
            $table->string('country_code', 2);
            $table->json('report')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('weatherables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_weather_id')->constrained('city_weather')->onDelete('cascade');
            $table->morphs('weatherable'); // Creates weatherable_type and weatherable_id
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Unique constraint with custom name to prevent duplicate associations
            $table->unique(['city_weather_id', 'weatherable_type', 'weatherable_id'], 'model_unique_weatherable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weatherables');
        Schema::dropIfExists('city_weather');
    }
};
