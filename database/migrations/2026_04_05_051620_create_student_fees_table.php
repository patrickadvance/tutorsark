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
        Schema::create('student_fees', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            // Debt owner — follows the person across class changes
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Enrollment that triggered the charge (nullable — debt persists if enrollment is deleted)
            $table->foreignId('academic_student_id')->nullable()->constrained('academic_students')->nullOnDelete();

            $table->foreignId('fee_invoice_id')
                ->nullable()
                ->constrained('fee_invoices')
                ->nullOnDelete();
            $table->foreignId('fee_structure_id')->constrained('fee_structures')->cascadeOnDelete();

            // Snapshot the amount at invoice time
            $table->decimal('amount', 10, 2);

            // Discount applied to this specific student's charge
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->text('discount_reason')->nullable();
            $table->foreignId('discount_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('discount_at')->nullable();

            $table->boolean('is_waived')->default(false);
            $table->text('waive_reason')->nullable();
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waived_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // One charge per student per fee structure, regardless of enrollment
            $table->unique(['user_id', 'fee_structure_id', 'deleted_at'], 'student_fees_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_fees');
    }
};
