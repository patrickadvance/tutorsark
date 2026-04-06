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
        Schema::create('fee_refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            // The invoice that was overpaid
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices')->cascadeOnDelete();

            // Denormalised — for fast per-student refund queries
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // The overpaid amount being refunded
            $table->decimal('amount', 10, 2);

            // Why the refund is being issued
            $table->text('reason');

            // Requester
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();

            // Workflow status: pending → approved/rejected → processed
            $table->string('status')->default('pending');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();

            // Destination bank account (student-provided)
            $table->foreignId('bank_account_id')
                ->constrained('bank_accounts')
                ->restrictOnDelete();

            // Filled in when the refund is marked as processed
            $table->string('transfer_reference')->nullable();
            $table->foreignId('transfer_bank_id')
                ->nullable()
                ->constrained('bank_accounts')
                ->nullOnDelete();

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
        Schema::dropIfExists('fee_refunds');
    }
};
