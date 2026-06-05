<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->foreignId('library_id')->constrained('libraries')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();

            $table->string('barcode')->unique();
            $table->string('condition')->default('good'); // good|fair|damaged|lost
            $table->string('source')->default('purchased'); // purchased|donated
            $table->date('acquisition_date')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('status')->default('available'); // available|borrowed|reserved|damaged|lost|withdrawn
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['library_id', 'status']);
            $table->index(['book_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
