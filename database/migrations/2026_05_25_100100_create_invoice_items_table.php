<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();

            // Polymorphic link to the source record (FeeStructure, TransportEnrollment, etc.)
            $table->string('itemable_type')->nullable();
            $table->unsignedBigInteger('itemable_id')->nullable();
            $table->index(['itemable_type', 'itemable_id']);

            $table->string('title');
            // Category: tuition | transport | hostel | exam | library | misc
            $table->string('category', 30)->default('misc');

            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);

            // Discount
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->text('discount_reason')->nullable();
            $table->foreignId('discount_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('discount_at')->nullable();

            // Waiver
            $table->boolean('is_waived')->default(false);
            $table->text('waive_reason')->nullable();
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waived_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
