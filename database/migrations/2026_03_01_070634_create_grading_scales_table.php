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
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->foreignId('grading_system_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 10);                    // e.g. "A1", "B2", "F9"
            $table->decimal('min_score', 5, 2)->unsigned();     // lower bound (inclusive)
            $table->decimal('max_score', 5, 2)->unsigned();     // upper bound (inclusive)
            $table->decimal('grade_point', 4, 2)->unsigned()->nullable()->default(null); // for GPA computation
            $table->string('remark')->nullable();           // e.g. "Excellent", "Credit", "Fail"
            $table->unsignedTinyInteger('position')->default(0);      // display / sort order
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['grading_system_id', 'grade', 'deleted_at'],
                'grading_scales_system_grade_unique'
            );
            $table->index(['school_id', 'grading_system_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_scales');
    }
};
