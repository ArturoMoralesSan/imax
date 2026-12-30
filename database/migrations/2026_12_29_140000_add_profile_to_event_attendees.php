<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ortodoncista, dentista general o estudiante. Ver EventAttendee::PROFILES.
        Schema::table('event_attendees', fn (Blueprint $table) => $table->string('profile', 30)->nullable()->after('email'));
    }

    public function down(): void
    {
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dropColumn('profile'));
    }
};
