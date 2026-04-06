<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('invoice_number')->nullable();
            
            // Debt owner — follows the person across class changes
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Enrollment snapshot (nullable — invoice survives if enrollment is deleted)
            $table->foreignId('academic_student_id')->nullable()->constrained('academic_students')->nullOnDelete();

            $table->foreignId('academic_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();

            $table->string('status')->default('pending');
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // One invoice per student per term
            $table->unique(['school_id', 'user_id', 'term_id'], 'fee_invoices_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoices');
    }
};
