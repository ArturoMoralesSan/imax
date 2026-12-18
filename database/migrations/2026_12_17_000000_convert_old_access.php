<?php

use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Pasa los roles del sistema anterior a Spatie y deja listos menú y permisos.
 */
return new class extends Migration
{
    /** Rol anterior (key_name) => rol nuevo. */
    private const ROLES = [
        'superadmin' => 'SuperAdmin',
        'branch' => 'encargado',
        'sorteo' => 'sorteos',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('old_roles')) {
            return;
        }

        (new RolesAndPermissionsSeeder)->run();
        (new MenuSeeder)->run();

        $old = DB::table('users')
            ->join('old_roles', 'old_roles.id', '=', 'users.role_id')
            ->pluck('old_roles.key_name', 'users.id');

        foreach ($old as $userId => $key) {
            // Un rol que no conocemos se conserva, sin permisos, para que el administrador se los dé.
            $role = self::ROLES[$key] ?? $key;
            Role::findOrCreate($role, 'web');
            User::findOrFail($userId)->syncRoles([$role]);
        }

        // Nombre completo en una sola columna.
        foreach (DB::table('users')->get(['id', 'name', 'last_name']) as $user) {
            DB::table('users')->where('id', $user->id)->update(['name' => trim("{$user->name} {$user->last_name}")]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role_id', 'last_name', 'avatar', 'provider', 'provider_id']);
        });

        foreach (['old_permission_role', 'old_permissions', 'old_roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        //
    }
};
