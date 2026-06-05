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

            // The model being assigned a role (e.g. User)
            $table->morphs('assignable');
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();

            // The context in which the role applies (e.g. Department, ClassArm)
            $table->morphs('context');

            // Assignment state
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('terminated_by')->nullable()->constrained('users')->nullOnDelete();

            // The period of the assignment
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_assignments');
    }
};
