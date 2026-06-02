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

            // Mirrors model_has_roles core shape with period tracking.
            $table->morphs('model');
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();

            // Optional scoped-context assignment (e.g., Division, Department).
            $table->nullableMorphs('roleable');

            // Nullable for platform-level roles.
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();

            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['model_type', 'model_id'], 'role_assignments_model_index');
            $table->index(['school_id', 'role_id'], 'role_assignments_school_role_index');
            $table->index(['roleable_type', 'roleable_id'], 'role_assignments_roleable_index');
            $table->index(['start_at', 'end_at'], 'role_assignments_period_index');
            $table->index(['role_id', 'model_type', 'model_id', 'end_at'], 'role_assignments_active_lookup_index');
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
