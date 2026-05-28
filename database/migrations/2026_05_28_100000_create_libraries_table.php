<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libraries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->unsignedSmallInteger('pickup_window_days')->default(2);
            
            // Fine configuration
            $table->decimal('fine_per_day', 10, 2)->default(0);
            $table->unsignedTinyInteger('grace_period_days')->default(0);

            // Borrow limits per member type
            $table->unsignedTinyInteger('max_books_student')->default(3);
            $table->unsignedTinyInteger('max_books_staff')->default(5);

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libraries');
    }
};
