<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Reglas de visibilidad por sucursal:
 * - Usuarios con "branches.all" (SuperAdmin) ven todas y pueden filtrar.
 * - El resto solo ve su propia sucursal.
 */
class BranchAccess
{
    public static function all(User $user): bool
    {
        return $user->canAccessAllBranches();
    }

    /**
     * Sucursal a usar como filtro. null = todas (solo para quien puede verlas).
     */
    public static function filterId(Request $request): ?int
    {
        $user = $request->user();

        if (self::all($user)) {
            return $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        }

        return $user->branch_id ?? 0; // 0 = no ve nada si no tiene sucursal
    }

    public static function ensure(User $user, ?int $branchId): void
    {
        if (self::all($user)) {
            return;
        }

        abort_if(! $branchId || (int) $user->branch_id !== $branchId, 403, 'No tienes acceso a esta sucursal.');
    }

    public static function scope(Builder $query, ?int $branchId, string $column = 'branch_id'): Builder
    {
        return $branchId === null ? $query : $query->where($column, $branchId);
    }

    /**
     * Doctores de una sucursal: los que dio de alta y los que le han enviado pacientes.
     */
    public static function doctors(Builder $query, ?int $branchId): Builder
    {
        return $branchId === null ? $query : $query->where(fn ($q) => $q
            ->where('doctors.branch_id', $branchId)
            ->orWhereHas('services', fn ($s) => $s->where('services.branch_id', $branchId)));
    }

    public static function ensureDoctor(User $user, Doctor $doctor): void
    {
        abort_unless(
            self::all($user) || self::doctors(Doctor::query()->whereKey($doctor->id), $user->branch_id ?? 0)->exists(),
            403,
            'Este doctor no es de tu sucursal.',
        );
    }

    /**
     * Borrar un doctor lo quita de todos sus servicios: una sucursal solo puede borrar
     * los que dio de alta y que no han enviado pacientes a otra.
     */
    public static function canDeleteDoctor(User $user, Doctor $doctor): bool
    {
        return self::all($user) || (
            $user->branch_id !== null
            && (int) $doctor->branch_id === (int) $user->branch_id
            && ! $doctor->services()->where('branch_id', '!=', $user->branch_id)->exists()
        );
    }

    /**
     * Sucursales que el usuario puede elegir en filtros.
     */
    public static function branches(User $user): Collection
    {
        return Branch::query()
            ->when(! self::all($user), fn ($q) => $q->whereKey($user->branch_id ?? 0))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
