<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('textbooks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // Core metadata
            $table->string('title');
            $table->string('author');
            $table->string('isbn');
            $table->string('edition');
            $table->string('publisher');
            $table->unsignedSmallInteger('published_year');
            $table->text('description')->nullable();

            // External URL (optional)
            $table->string('external_url')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'is_active']);
        });

        Schema::create('subject_allocation_textbook', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_allocation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('textbook_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['subject_allocation_id', 'textbook_id'], 'sat_alloc_textbook_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_allocation_textbook');
        Schema::dropIfExists('textbooks');
    }
};
