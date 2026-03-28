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
        Schema::create('score_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained()->cascadeOnDelete();
            $table->string('name');                          // e.g. "1st Continuous Assessment"
            $table->string('code', 20);                     // e.g. "CA1", "EXAM"
            $table->decimal('max_score', 5, 2)->unsigned()->default(100); // maximum obtainable marks
            $table->unsignedTinyInteger('position')->default(0);      // display order
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['academic_class_id', 'code'], 'score_types_class_code_unique');
            $table->index(['school_id', 'academic_class_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('score_types');
    }
};
