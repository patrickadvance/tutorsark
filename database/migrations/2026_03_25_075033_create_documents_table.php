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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            // Polymorphic owner (AdmissionApplication, StudentProfile, etc.)
            $table->morphs('documentable');

            // Optional link to a requirement fulfilled by this document
            // No FK constraint — managed via Eloquent; set null via DeleteDocument action
            $table->unsignedBigInteger('document_requirement_id')->nullable()->index();

            // File metadata
            $table->string('name');               // display name
            $table->string('original_name');      // original filename from upload
            $table->string('path');               // storage path
            $table->string('disk')->default('local');
            $table->string('mime_type');
            $table->string('extension', 20);
            $table->unsignedBigInteger('size');   // bytes
            $table->string('checksum', 64)->nullable();

            // Classification
            $table->string('category')->default('general');
            $table->string('visibility')->default('private');

            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();

            // Who uploaded it (null = anonymous public submission)
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
