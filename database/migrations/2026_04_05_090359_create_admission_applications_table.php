<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('admission_applications');

        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('reference_code', 50)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 100)->nullable();
            // Previous school information
            $table->string('previous_school_name', 255)->nullable();
            $table->string('previous_class', 100)->nullable();
            $table->text('previous_school_address')->nullable();
            // Academic information
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('admission_schedule_id')->nullable()->constrained('admission_schedules')->nullOnDelete();
            // Guardian / parent information
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relationship', 50)->nullable();
            $table->string('guardian_phone', 30)->nullable();
            $table->string('guardian_email', 255)->nullable();
            // Address
            $table->text('address')->nullable();
            // Status tracking
            $table->string('status', 50)->default('pending');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->boolean('is_active')->default(true);
            // Who submitted (authenticated user, if any)
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            // When converted to a student
            $table->foreignId('student_profile_id')->nullable()->constrained('student_profiles')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'reference_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};

