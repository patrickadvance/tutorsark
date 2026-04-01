<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('id_cards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->foreignId('academic_session_id')
                ->nullable()
                ->constrained('academic_sessions')
                ->nullOnDelete();
            $table->morphs('identifiable');               // identifiable_type + identifiable_id
            $table->string('rfid_uid')->nullable();       // RFID chip UID
            $table->string('card_number', 50)->unique();  // visible printed number
            $table->date('issued_at');
            $table->boolean('is_active')->default(true);
            $table->string('status', 50)->default('active');
            $table->foreignId('status_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'identifiable_type', 'identifiable_id', 'deleted_at'], 'id_cards_identifiable_school_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('id_cards');
    }
};
