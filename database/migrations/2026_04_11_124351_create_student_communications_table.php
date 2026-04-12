<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_communications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_student_id')->constrained('academic_students')->cascadeOnDelete();
            $table->enum('type', ['note', 'achievement', 'concern', 'incident', 'reminder'])->default('note');
            $table->text('body');
            $table->boolean('requires_acknowledgment')->default(false);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users');
            $table->text('acknowledgment_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_communications');
    }
};