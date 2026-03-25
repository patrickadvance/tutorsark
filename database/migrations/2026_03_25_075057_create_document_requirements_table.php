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
        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            // Which model class this requirement applies to (PHP FQCN, e.g. App\Models\AdmissionApplication)
            $table->string('documentable_type')->index();

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->default('general');

            $table->boolean('is_required')->default(true);
            $table->boolean('allow_multiple')->default(false);

            // Validation constraints
            $table->json('accepted_types')->nullable();   // e.g. ['image/jpeg','application/pdf']
            $table->unsignedInteger('max_size_kb')->nullable(); // max file size in KB

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_requirements');
    }
};
