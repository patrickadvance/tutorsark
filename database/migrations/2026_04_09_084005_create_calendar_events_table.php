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
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('date');
            $table->date('end_date')->nullable();
            $table->string('type')->default('holiday');   // holiday | break | event
            $table->string('applies_to')->default('all'); // all | students | staff
            $table->boolean('is_half_day')->default(false);
            $table->string('half_day_period')->nullable(); // morning | afternoon
            $table->boolean('is_recurring')->default(false);
            $table->string('location')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['school_id', 'date', 'end_date'], 'calendar_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
