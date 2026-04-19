<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_portals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('portal'); // PortalEnum value

            $table->timestamps();

            // One active portal preference per user per school
            $table->unique(['user_id', 'school_id'], 'user_portals_user_school_unique');
            $table->index(['school_id', 'portal'], 'user_portals_school_portal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_portals');
    }
};
