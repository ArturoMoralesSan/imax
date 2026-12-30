<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cuándo se envió la confirmación por correo; null = no se ha enviado o falló.
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dateTime('emailed_at')->nullable()->after('hold_until'));
    }

    public function down(): void
    {
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dropColumn('emailed_at'));
    }
};
