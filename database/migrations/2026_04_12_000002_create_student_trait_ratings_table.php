<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_trait_ratings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_trait_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1–5
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['academic_student_id', 'term_id', 'student_trait_id', 'deleted_at'],
                'trait_ratings_student_term_trait_unique'
            );
            $table->index(['school_id', 'academic_student_id', 'term_id'], 'trait_ratings_school_student_term_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_trait_ratings');
    }
};
