<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Role;

/**
 * Destinatarios de las notificaciones internas.
 */
class Notify
{
    /**
     * Quienes autorizan eliminaciones: SuperAdmin y cualquier rol con "delete-requests.approve".
     */
    public static function approvers(): Collection
    {
        return self::active(self::withPermission('delete-requests.approve'));
    }

    private static function withPermission(string $permission): Collection
    {
        $users = self::superAdmins();

        try {
            $users = $users->merge(User::permission($permission)->get());
        } catch (PermissionDoesNotExist) {
            // permiso aún no sembrado
        }

        return $users;
    }

    private static function superAdmins(): Collection
    {
        if (! Role::query()->where('name', 'SuperAdmin')->exists()) {
            return new Collection;
        }

        return User::role('SuperAdmin')->get();
    }

    private static function active(Collection $users): Collection
    {
        return $users->unique('id')->filter(fn (User $u) => $u->is_active)->values();
    }
}
