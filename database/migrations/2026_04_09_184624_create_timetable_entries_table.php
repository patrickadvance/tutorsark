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
        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('day_of_week'); // 1 = Monday … 7 = Sunday (ISO 8601)
            // What is taught / by whom
            $table->foreignId('subject_allocation_id')->nullable()->constrained()->nullOnDelete();
            // Optional per-slot room override
            $table->foreignId('class_room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            // One slot per period per day per timetable
            $table->unique(
                ['timetable_id', 'period_id', 'day_of_week'],
                'timetable_entries_slot_unique'
            );
            $table->index(['school_id', 'timetable_id', 'day_of_week'], 'timetable_entries_lookup_idx');
            // Enables fast teacher conflict checks across timetables
            $table->index(['subject_allocation_id', 'period_id', 'day_of_week'], 'timetable_entries_conflict_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
    }
};
