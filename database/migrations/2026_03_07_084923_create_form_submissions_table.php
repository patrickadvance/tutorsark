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
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('form_id')->constrained()->onDelete('cascade');
            $table->string('reference_code')->unique(); // submission unique identifier

            $table->boolean('is_active')->default(true);
            $table->string('status')->default('submitted'); // submitted, in_review, approved, rejected, etc.
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');
            $table->timestamp('submitted_at')->nullable();
            $table->json('metadata')->nullable(); // Store additional metadata (IP, user agent, etc.)
            $table->json('context')->nullable(); // Store context information as JSON e.g feedback etc

            $table->timestamps();
            $table->softDeletes();

            $table->index(['form_id', 'submitted_by']);
            $table->index(['form_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
