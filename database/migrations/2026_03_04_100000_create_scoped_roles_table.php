<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A polymorphic pivot that assigns a Spatie role to a user
     * *in the context of* a specific model (Department, AcademicClass, etc.).
     *
     * Examples:
     *  - user 5 → role "teacher"  → Department 3
     *  - user 5 → role "hod"      → Department 7
     *  - user 5 → role "form-teacher" → AcademicClass 12
     */
    public function up(): void
    {
        Schema::create('scoped_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->morphs('roleable'); // roleable_type + roleable_id
            $table->boolean('is_active')->default(true);
            $table->string('status')->default('active'); // ModelRoleStatus enum
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->timestamps();

            // A user can only hold a given role once per model instance
            $table->unique(
                ['user_id', 'role_id', 'roleable_type', 'roleable_id'],
                'scoped_roles_unique'
            );

            // Fast look-ups: "all users with role X in model Y"
            $table->index(
                ['roleable_type', 'roleable_id', 'role_id'],
                'scoped_roles_roleable_role'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scoped_roles');
    }
};
