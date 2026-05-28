<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_id')->constrained('libraries')->cascadeOnDelete();

            $table->string('title');
            $table->string('author');
            $table->string('isbn')->nullable();
            $table->string('publisher')->nullable();
            $table->string('edition')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->unsignedSmallInteger('pages')->nullable();
            $table->string('language')->default('english');
            $table->json('genre')->nullable();
            $table->string('category')->nullable();
            $table->string('call_number')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('external_url')->nullable();
            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['library_id', 'is_active']);
            $table->index(['library_id', 'category']);
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('book_subject_allocation', function (Blueprint $table) {
            $table->unsignedBigInteger('book_id');
            $table->unsignedBigInteger('subject_allocation_id');
            $table->timestamps();

            $table->primary(['book_id', 'subject_allocation_id']);

            $table->foreign('book_id')
                ->references('id')->on('books')
                ->cascadeOnDelete();

            $table->foreign('subject_allocation_id')
                ->references('id')->on('subject_allocations')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_subject_allocation');
        Schema::dropIfExists('books');
    }
};
