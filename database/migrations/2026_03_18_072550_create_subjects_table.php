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
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_system')->default(false);
            $table->string('name');
            $table->char('code', 10);
            $table->text('description')->nullable();
            $table->foreignId('subject_head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type')->default('core'); // core, elective, optional
            $table->boolean('is_active')->default(true);
            $table->string('status')->default('active'); // active, archived
            $table->foreignId('status_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_system');
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('subject_allocations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['academic_class_id', 'subject_id'],
                'subject_allocations_class_subject_unique'
            );
            $table->index(['school_id', 'academic_class_id']);
            $table->index(['school_id', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subject_allocations');
        Schema::dropIfExists('subjects');
    }
};
