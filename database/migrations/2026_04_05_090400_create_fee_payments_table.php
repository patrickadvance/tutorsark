<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            // Polymorphic target (e.g. FeeInvoice, AdmissionApplication)
            $table->nullableMorphs('payable');

            // Denormalised — avoids joins for per-user payment reporting
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->decimal('amount', 10, 2);
            $table->string('channel');                       // bank_transfer, pos, cash, card, ussd…
            $table->datetime('paid_at');                     // when money was received / payment date

            $table->string('gateway')->nullable();           // paystack, flutterwave, manual, etc.
            $table->json('gateway_data')->nullable();        // raw webhook / API response

            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('receipt_number')->nullable();    // school-issued receipt (set at confirmation)
            $table->string('reference_number')->nullable();  // external / gateway ref — unique per school

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();

            // Status tracking (HasStatusTracking trait)
            $table->string('status')->default('pending');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // reference_number must be unique within a school (NULLs are excluded by DB engine)
            $table->unique(['school_id', 'reference_number'], 'payments_school_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
