<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_schedule_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_schedule_id')->constrained('transport_schedules')->cascadeOnDelete();
            $table->string('schedule_type', 20); // pickup / dropoff / round_trip
            $table->decimal('amount', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['transport_schedule_id', 'schedule_type'], 'ts_prices_schedule_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_schedule_prices');
    }
};
