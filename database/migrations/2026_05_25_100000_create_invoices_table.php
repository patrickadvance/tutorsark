<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            $table->string('invoice_number')->nullable()->index();

            // Type: school_fee | transport | hostel | exam | manual
            $table->string('type', 30)->default('school_fee');

            // The student (debt owner)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Academic context (nullable for manual/ad-hoc invoices)
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();

            // Financial totals — kept in sync by recalculateTotals()
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);

            // Status: pending | partial | paid | cancelled
            $table->string('status', 20)->default('pending')->index();

            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();

            // Staff member who generated this invoice (null for system-generated)
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'user_id']);
            $table->index(['school_id', 'type', 'status']);
            $table->index(['school_id', 'academic_session_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
