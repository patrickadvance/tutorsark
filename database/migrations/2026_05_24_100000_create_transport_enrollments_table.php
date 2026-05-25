<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_enrollments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_schedule_id')->constrained('transport_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('schedule_type', 20); // pickup / dropoff / round_trip
            $table->json('pickup_address')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['school_id', 'transport_schedule_id', 'user_id', 'schedule_type'],
                'transport_enrollments_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_enrollments');
    }
};
