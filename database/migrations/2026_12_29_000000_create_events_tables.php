<?php

use App\Models\Link;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Eventos: tablas nuevas; no toca ninguna de las que ya existen en producción.
 */
return new class extends Migration
{
    private const PERMISSIONS = ['events.view', 'events.create', 'events.edit', 'events.delete'];

    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('event_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('done')->default(false);
            $table->timestamps();
        });

        Schema::create('event_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('status', 20)->default('interested');
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('follow_up_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $this->addToMenu();
    }

    public function down(): void
    {
        Menu::query()->where('name', 'Eventos')->delete();
        Permission::query()->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('event_attendees');
        Schema::dropIfExists('event_tasks');
        Schema::dropIfExists('events');
    }

    /**
     * En un sistema ya instalado agrega permisos y menú sin volver a correr los
     * seeders, que reconstruyen todo. En una instalación nueva los crean ellos.
     */
    private function addToMenu(): void
    {
        if (! Menu::query()->exists()) {
            return;
        }

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $order = Menu::query()->where('name', 'Administración')->value('order') ?? Menu::query()->max('order') + 1;
        Menu::query()->where('order', '>=', $order)->increment('order');

        $menu = Menu::create(['name' => 'Eventos', 'icon' => 'CalendarDays', 'order' => $order, 'route' => null, 'is_submenu' => true]);
        $links = [
            ['Nuevo evento', 'FilePlus', 'admin.events.create', 'events.create'],
            ['Lista de eventos', 'CalendarDays', 'admin.events.index', 'events.view'],
        ];
        foreach ($links as $i => [$name, $icon, $route, $permission]) {
            Link::create([
                'menu_id' => $menu->id,
                'name' => $name,
                'icon' => $icon,
                'order' => $i + 1,
                'route' => $route,
                'permission_id' => Permission::query()->where('name', $permission)->where('guard_name', 'web')->value('id'),
            ]);
        }
    }
};
