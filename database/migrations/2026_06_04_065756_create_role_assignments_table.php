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
        Schema::create('role_assignments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();

            // The context in which the role applies (e.g. Department, ClassArm)
            $table->morphs('context');

            // Assignment state
            $table->boolean('is_active')->default(true)->index();
            $table->string('status')->default('active');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();

            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('terminated_by')->nullable()->constrained('users')->nullOnDelete();

            // The period of the assignment
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();

            $table->timestamps();


            $table->index(['context_type', 'context_id', 'role_id', 'is_active'], 'role_assignments_context_role_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
