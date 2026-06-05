<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_loans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('library_id')->constrained('libraries')->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained('book_copies')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('library_members')->cascadeOnDelete();

            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('issued_at');
            $table->date('due_date');

            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status')->default('issued'); // issued|returned|overdue|lost

            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->boolean('fine_waived')->default(false);
            $table->boolean('fine_paid')->default(false);
            $table->timestamp('fine_paid_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['library_id', 'status']);
            $table->index(['member_id', 'status']);
            $table->index(['book_copy_id', 'status']);
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_loans');
    }
};
