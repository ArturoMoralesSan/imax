<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entrada al evento: el QR lleva el token y se usa una sola vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dateTime('checked_in_at')->nullable()->after('emailed_at'));

        // Los pagados que se capturaron en el panel no tenían token; sin él no hay QR.
        DB::table('event_attendees')->where('status', 'paid')->whereNull('token')->update(['token' => DB::raw('UUID()')]);
    }

    public function down(): void
    {
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dropColumn('checked_in_at'));
    }
};
