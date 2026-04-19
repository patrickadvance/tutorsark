<?php

declare(strict_types=1);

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
        Schema::create('schools', function (Blueprint $table) {
            $table->id('id');
            $table->uuid('uuid')->unique();

            // your custom columns may go here
            $table->foreignId('school_admin_id')->nullable()->constrained('users')->onUpdate('cascade')->onDelete('cascade');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('logo')->nullable();
            $table->string('status')->default('active');

            $table->json('data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('current_school_id')
                ->nullable()
                ->after('id')
                ->constrained('schools')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });

        Schema::create('schoolables', function (Blueprint $table) {
            $table->unique(['schoolable_type', 'schoolable_id', 'school_id']);

            $table->id();
            $table->morphs('schoolable');
            $table->foreignId('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schoolables');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_school_id']);
            $table->dropColumn('current_school_id');
        });
        Schema::dropIfExists('schools');
    }
};
