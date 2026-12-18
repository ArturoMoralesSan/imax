<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Sistema anterior: libera los nombres "roles" y "permissions" para Spatie y
 * quita el menú viejo. Los roles se conservan con otro nombre hasta que
 * 2026_12_17_000000_convert_old_access asigna a cada usuario su rol nuevo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->isOldDatabase()) {
            return;
        }

        foreach (['dashboard_links', 'dashboard_submenus', 'dashboard_sections'] as $table) {
            Schema::dropIfExists($table);
        }

        foreach (['permission_role', 'permissions', 'roles'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasTable("old_{$table}")) {
                Schema::rename($table, "old_{$table}");
            }
        }
    }

    public function down(): void
    {
        //
    }

    private function isOldDatabase(): bool
    {
        return Schema::hasTable('users') && Schema::hasColumn('users', 'role_id');
    }
};
