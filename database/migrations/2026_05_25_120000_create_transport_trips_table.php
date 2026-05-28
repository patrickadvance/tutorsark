<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_trips', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_schedule_id')->constrained()->cascadeOnDelete();

            $table->date('date');
            $table->string('schedule_type');     // mirrors enrollment schedule_type for roster filtering
            $table->string('status')->default('scheduled');

            // Relief overrides — null means use the schedule's default
            $table->foreignId('relief_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('relief_vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();

            $table->time('departed_at')->nullable();
            $table->time('arrived_at')->nullable();
            $table->text('notes')->nullable();

            $table->time('estimated_departure_at')->nullable();
            $table->time('estimated_arrival_at')->nullable();
            $table->unsignedSmallInteger('total_boarded')->default(0);
            $table->unsignedSmallInteger('total_absent')->default(0);
            $table->unsignedSmallInteger('total_delivered')->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            // One trip per schedule per date per type
            $table->unique(
                ['school_id', 'transport_schedule_id', 'date', 'schedule_type'],
                'transport_trips_unique'
            );
            $table->index(['school_id', 'date']);
            $table->index(['transport_schedule_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_trips');
    }
};
