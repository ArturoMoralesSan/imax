<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Folio de compra consecutivo por evento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Iniciales del evento; se fijan en la primera compra aunque después cambie el nombre.
            $table->string('folio_prefix', 10)->nullable()->unique()->after('capacity');
            // Último número entregado: aunque se borre un asistente, su folio no se repite.
            $table->unsignedInteger('last_folio')->default(0)->after('folio_prefix');
        });
        Schema::table('event_attendees', fn (Blueprint $table) => $table->string('folio', 30)->nullable()->unique()->after('event_id'));

        // Quien ya pagó o recibió su correo conserva el folio que se le dio.
        DB::table('event_attendees')
            ->where(fn ($q) => $q->where('status', 'paid')->orWhereNotNull('emailed_at'))
            ->update(['folio' => DB::raw("CONCAT('EV-', LPAD(id, GREATEST(5, CHAR_LENGTH(id)), '0'))")]);
    }

    public function down(): void
    {
        Schema::table('event_attendees', function (Blueprint $table) {
            $table->dropUnique(['folio']);
            $table->dropColumn('folio');
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropUnique(['folio_prefix']);
            $table->dropColumn(['folio_prefix', 'last_folio']);
        });
    }
};
