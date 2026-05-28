<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_id')
                ->nullable()
                ->after('school_id')
                ->constrained()
                ->nullOnDelete();

            $table->string('member_type'); // student|staff
            $table->string('membership_number')->unique();
            $table->date('membership_expiry_date')->nullable();
            $table->string('status')->default('active'); // active|suspended|expired

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['library_id', 'user_id']);
            $table->index(['library_id', 'status']);
            $table->index(['library_id', 'member_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_members');
    }
};
