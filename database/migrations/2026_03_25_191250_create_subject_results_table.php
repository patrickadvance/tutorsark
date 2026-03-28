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
        Schema::create('subject_results', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_system_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->decimal('total_score', 5, 2)->unsigned()->default(0); // computed total
            $table->string('grade', 10)->nullable();        // e.g. "A1"
            $table->decimal('grade_point', 4, 2)->unsigned()->nullable();
            $table->string('remark')->nullable();
            $table->unsignedSmallInteger('class_position')->nullable();  // position in class for this subject
            $table->unsignedSmallInteger('class_size')->nullable();      // total students examined
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['academic_student_id', 'subject_id', 'term_id', 'deleted_at'],
                'subject_results_student_subject_term_unique'
            );
            $table->index(['school_id', 'term_id']);
            $table->index(['school_id', 'academic_student_id', 'term_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subject_results');
    }
};
