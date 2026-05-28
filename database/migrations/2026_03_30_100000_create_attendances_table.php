<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // WHO: AcademicStudent, StaffProfile, etc.
            $table->morphs('attendable');

            // CONTEXT: AcademicClass, Department, etc. (nullable — e.g. staff with no class)
            $table->nullableMorphs('contextable');

            // Make check_in_by nullable (it's only set when a check-in time is stamped)
            $table->foreignId('check_in_by')->nullable()->constrained('users')->nullOnDelete();

            // Add check_out_by — only set when a check-out time is stamped
            $table->foreignId('check_out_by')->nullable()->constrained('users')->nullOnDelete();
        
            $table->date('date');
            $table->string('status', 20)->default('absent');
             $table->boolean('is_late')->default(false);
            $table->boolean('is_excused')->default(false);
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            // One attendance record per attendable per context (trip/class) per date
            $table->unique(
                ['school_id', 'attendable_type', 'attendable_id', 'contextable_type', 'contextable_id', 'date'],
                'attendances_attendable_context_date_unique'
            );

            // Fast lookups by context (class/department) + date
            $table->index(
                ['school_id', 'contextable_type', 'contextable_id', 'date'],
                'attendances_context_date_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
