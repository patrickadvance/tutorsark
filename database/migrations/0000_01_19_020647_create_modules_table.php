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
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('slug');
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('modules')
                ->onDelete('cascade');
            $table->json('context')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('active');
        });

        Schema::create('modulables', function (Blueprint $table) {
            $table->id();
            $table->morphs('modulable');
            $table->foreignId('module_id')->references('id')->on('modules')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['modulable_type', 'modulable_id', 'module_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modulables');
        Schema::dropIfExists('modules');
    }
};
