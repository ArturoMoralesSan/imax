<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Página pública de eventos: momentos de venta y pago de cada asistente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->boolean('is_public')->default(false)->after('image'));

        Schema::create('event_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2)->default(0);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::table('event_attendees', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('amount');
            // Nombre y no llave: se conserva aunque el momento de venta se edite o se quite.
            $table->string('phase')->nullable()->after('payment_method');
            // Solo los registros de la página pública tienen token.
            $table->uuid('token')->nullable()->unique()->after('phase');
            $table->string('mp_payment_id', 40)->nullable()->after('token');
            // Hasta cuándo se aparta el lugar mientras la persona paga.
            $table->dateTime('hold_until')->nullable()->after('mp_payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('event_attendees', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn(['payment_method', 'phase', 'token', 'mp_payment_id', 'hold_until']);
        });
        Schema::dropIfExists('event_phases');
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('is_public'));
    }
};
