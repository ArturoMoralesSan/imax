<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $crud = ['view', 'create', 'edit', 'delete'];
        $modules = [
            'dashboard' => ['view'],
            'services' => $crud,
            'expenses' => $crud,
            'delete-requests' => ['view', 'create', 'approve'],
            'doctors' => $crud,
            'studies' => $crud,
            'payments' => $crud,
            'type-expenses' => $crud,
            'branches' => [...$crud, 'all'],   // all: ver y operar todas las sucursales
            'races' => $crud,
            'registrations' => $crud,          // participantes de las carreras
            'statistics' => ['view'],
            'closures' => ['view'],
            'giveaways' => [...$crud, 'validate'],
            'events' => $crud,                 // edit: también checklist y asistentes
            'users' => $crud,
            'roles' => $crud,
            'permissions' => $crud,
        ];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$module}.{$action}", 'guard_name' => 'web']);
            }
        }

        // SuperAdmin: acceso total mediante Gate::before.
        Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);

        // Encargado de sucursal: lo mismo que podía hacer en el sistema anterior. Borra con autorización y no ve Indicadores.
        Role::firstOrCreate(['name' => 'encargado', 'guard_name' => 'web'])->syncPermissions([
            'dashboard.view',
            'services.view', 'services.create', 'services.edit',
            'expenses.view', 'expenses.create', 'expenses.edit',
            'delete-requests.view', 'delete-requests.create',
            'doctors.view', 'doctors.create', 'doctors.edit', 'doctors.delete',
            'races.view', 'races.create', 'races.edit', 'races.delete',
            'registrations.view', 'registrations.create', 'registrations.edit', 'registrations.delete',
        ]);

        // Sorteos: solo ese módulo.
        Role::firstOrCreate(['name' => 'sorteos', 'guard_name' => 'web'])->syncPermissions([
            'dashboard.view',
            'giveaways.view', 'giveaways.create', 'giveaways.edit', 'giveaways.delete', 'giveaways.validate',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
