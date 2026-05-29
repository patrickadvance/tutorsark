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
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('form_type')->default('custom');
            $table->string('slug')->unique();
            $table->string('reference_code'); // form unique identifier
            $table->json('settings')->nullable(); // Store form settings as JSON []

            $table->boolean('is_active')->default(true);
            $table->string('status')->default('draft'); // draft, published, active, closed, archived etc.
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();

            $table->boolean('requires_authentication')->default(false);
            $table->boolean('allow_multiple_submissions')->default(false);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->boolean('send_email_notification')->default(false);
            $table->boolean('required')->default(false);
            $table->unsignedInteger('max_submissions')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'form_type']);
            $table->index(['school_id', 'slug']);
            $table->index(['school_id', 'reference_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
