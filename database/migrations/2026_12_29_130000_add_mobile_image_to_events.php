<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cartel vertical para celulares; sin él se usa el normal.
        Schema::table('events', fn (Blueprint $table) => $table->string('image_mobile')->nullable()->after('image'));
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('image_mobile'));
    }
};
