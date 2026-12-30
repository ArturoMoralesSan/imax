<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // null = sin límite de personas.
        Schema::table('events', fn (Blueprint $table) => $table->unsignedInteger('capacity')->nullable()->after('price'));
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('capacity'));
    }
};
