<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El checklist pasa de hecho/no hecho a pendiente, en proceso o completada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_tasks', fn (Blueprint $table) => $table->string('status', 20)->default('pending')->after('name'));
        DB::table('event_tasks')->where('done', true)->update(['status' => 'done']);
        Schema::table('event_tasks', fn (Blueprint $table) => $table->dropColumn('done'));
    }

    public function down(): void
    {
        Schema::table('event_tasks', fn (Blueprint $table) => $table->boolean('done')->default(false)->after('name'));
        DB::table('event_tasks')->where('status', 'done')->update(['done' => true]);
        Schema::table('event_tasks', fn (Blueprint $table) => $table->dropColumn('status'));
    }
};
