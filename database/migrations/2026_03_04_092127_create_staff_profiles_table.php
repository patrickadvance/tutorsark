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
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('primary_department_id')
                ->nullable()
                ->constrained('departments')
                ->nullOnDelete();
           
            $table->string('staff_number')->nullable(); // Unique staff number per school
            $table->string('employment_type')->default('full-time'); // full-time, part-time, contract
            
            $table->boolean('is_active')->default(true);
            $table->string('status')->default('active'); // active, on-leave, suspended, terminated, resigned
            $table->foreignId('status_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();
            $table->timestamp('status_at')->nullable();


            $table->date('date_employed')->nullable();
            $table->date('probation_ends_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();


            $table->unique(['school_id', 'user_id']);
            $table->index(['school_id', 'staff_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
