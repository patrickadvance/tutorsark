<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('developer_access_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->boolean('is_active')->default(false);
            $table->foreignId('status_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamps();

            // One application record per user (updated on re-apply)
            $table->unique('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_access_applications');
    }
};
