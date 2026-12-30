<?php

namespace Database\Seeders;

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // Se reconstruye el menú completo.
        Link::query()->delete();
        Menu::query()->delete();

        Menu::create([
            'name' => 'Panel',
            'icon' => 'LayoutDashboard',
            'order' => 1,
            'route' => 'admin.dashboard',
            'is_submenu' => false,
        ]);

        $this->menu('Servicios', 'ClipboardList', 2, [
            ['Registrar servicio', 'FilePlus', 'admin.services.create', 'services.create'],
            ['Lista de servicios', 'ClipboardList', 'admin.services.index', 'services.view'],
            ['Doctores', 'Stethoscope', 'admin.doctors.index', 'doctors.view'],
            ['Estudios', 'ScanLine', 'admin.studies.index', 'studies.view'],
            ['Tipos de pago', 'CreditCard', 'admin.payments.index', 'payments.view'],
            ['Sucursales', 'Building2', 'admin.branches.index', 'branches.view'],
        ]);

        $this->menu('Gastos', 'Wallet', 3, [
            ['Registrar gasto', 'FilePlus', 'admin.expenses.create', 'expenses.create'],
            ['Lista de gastos', 'Receipt', 'admin.expenses.index', 'expenses.view'],
            ['Tipos de gasto', 'Tag', 'admin.type-expenses.index', 'type-expenses.view'],
        ]);

        $this->menu('Indicadores', 'ChartColumn', 4, [
            ['Estadísticas de servicios', 'ChartColumn', 'admin.statistics.services', 'statistics.view'],
            ['Estadísticas de gastos', 'ChartPie', 'admin.statistics.expenses', 'statistics.view'],
            ['Cierres diarios', 'Calculator', 'admin.closures.index', 'closures.view'],
        ]);

        $this->menu('Carreras', 'Trophy', 5, [
            ['Carreras', 'Flag', 'admin.races.index', 'races.view'],
            ['Participantes', 'UsersRound', 'admin.registrations.index', 'registrations.view'],
            ['Estadísticas', 'ChartColumn', 'admin.registrations.stats', 'registrations.view'],
        ]);

        $this->menu('Sorteos', 'Gift', 6, [
            ['Lista de sorteos', 'Gift', 'admin.giveaways.index', 'giveaways.view'],
            ['Validar participante', 'BadgeCheck', 'admin.giveaways.validator', 'giveaways.validate'],
        ]);

        $this->menu('Eventos', 'CalendarDays', 7, [
            ['Nuevo evento', 'FilePlus', 'admin.events.create', 'events.create'],
            ['Lista de eventos', 'CalendarDays', 'admin.events.index', 'events.view'],
        ]);

        $this->menu('Administración', 'Settings', 8, [
            ['Solicitudes de eliminación', 'Trash2', 'admin.delete-requests.index', 'delete-requests.view'],
            ['Usuarios', 'Users', 'admin.users.index', 'users.view'],
            ['Roles', 'Shield', 'admin.roles.index', 'roles.view'],
            ['Permisos', 'KeyRound', 'admin.permissions.index', 'permissions.view'],
        ]);
    }

    private function menu(string $name, string $icon, int $order, array $links): void
    {
        $menu = Menu::create([
            'name' => $name,
            'icon' => $icon,
            'order' => $order,
            'route' => null,
            'is_submenu' => true,
        ]);

        foreach ($links as $i => [$label, $linkIcon, $route, $permission]) {
            Link::create([
                'menu_id' => $menu->id,
                'name' => $label,
                'icon' => $linkIcon,
                'order' => $i + 1,
                'route' => $route,
                'permission_id' => Permission::where('name', $permission)->where('guard_name', 'web')->value('id'),
            ]);
        }
    }
}
