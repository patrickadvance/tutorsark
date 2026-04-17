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
        Schema::create('student_results', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('total_subjects')->default(0);
            $table->unsignedTinyInteger('subjects_passed')->default(0);
            $table->decimal('total_score', 7, 2)->unsigned()->default(0);   // sum of all subject totals
            $table->decimal('average_score', 5, 2)->unsigned()->default(0); // total_score / total_subjects
            $table->decimal('grade_point_average', 4, 2)->unsigned()->nullable();
            $table->unsignedSmallInteger('class_position')->nullable();  // position in class
            $table->unsignedSmallInteger('class_size')->nullable();      // total students in class
            $table->text('teacher_remarks')->nullable();
            $table->text('division_head_remarks')->nullable();
            $table->boolean('is_promoted')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['academic_student_id', 'term_id', 'deleted_at'],
                'student_results_student_term_unique'
            );
            $table->index(['school_id', 'term_id']);
            $table->index(['school_id', 'academic_student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_results');
    }
};
