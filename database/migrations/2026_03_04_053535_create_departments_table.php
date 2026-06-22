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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->char('code', 3)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('hod_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('active');
            $table->boolean('is_active')->default(true);
            $table->foreignId('status_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('departmentables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->morphs('departmentable');
            $table->timestamps();

            $table->unique(['department_id', 'departmentable_id', 'departmentable_type'], 'departmentables_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departmentables');
        Schema::dropIfExists('departments');
    }
};
