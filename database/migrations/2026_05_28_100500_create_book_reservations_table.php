<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_reservations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('library_id')->constrained('libraries')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('library_members')->cascadeOnDelete();

            $table->timestamp('reserved_at');
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('pending'); // pending|fulfilled|cancelled|expired

            // Set when fulfilled
            $table->foreignId('fulfilled_loan_id')->nullable()->constrained('book_loans')->nullOnDelete();

            $table->timestamps();

            $table->index(['library_id', 'status']);
            $table->index(['book_id', 'status']);
            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reservations');
    }
};
