<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_maintenances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->string('maintenance_type');
            $table->string('title');
            $table->string('status')->default('scheduled');
            $table->string('service_provider')->nullable();
            $table->unsignedBigInteger('odometer_reading')->nullable();
            $table->decimal('cost', 15, 2)->nullable();
            $table->date('scheduled_date')->nullable();
            $table->date('maintenance_date');
            $table->date('completed_date')->nullable();
            $table->date('next_maintenance_date')->nullable();
            $table->unsignedBigInteger('next_service_odometer')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'vehicle_id']);
            $table->index(['maintenance_type', 'status']);
            $table->index('maintenance_date');
            $table->index('next_maintenance_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_maintenances');
    }
};
