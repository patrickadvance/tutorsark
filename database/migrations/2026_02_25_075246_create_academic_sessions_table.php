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
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('status')->default('draft');
            $table->string('code', 20)->nullable();
            $table->unsignedSmallInteger('year')->default(now()->year);
            $table->char('batch', 1)->nullable();

            $table->unsignedTinyInteger('max_terms')->default(3);
            $table->timestamp('admission_opens_at')->nullable();
            $table->timestamp('admission_closes_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['school_id', 'year', 'batch'],
                'academic_sessions_school_year_batch_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_sessions');
    }
};
