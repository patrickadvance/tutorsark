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
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            // Denormalised — avoids join for per-student payment reporting
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Payment is made against the invoice, not individual fee lines
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices')->cascadeOnDelete();

            $table->decimal('amount', 10, 2);
            $table->string('payment_method');
            $table->date('payment_date');
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->restrictOnDelete();
            $table->string('receipt_number');               // School-issued receipt (required)
            $table->string('reference_number');              // External ref — bank teller / cheque / POS (required, no cash)

            // Staff member who entered the payment
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
