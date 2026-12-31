<?php

use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ClosureController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeletionController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\EventAttendeeController;
use App\Http\Controllers\Admin\EventCheckInController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventPartnerController;
use App\Http\Controllers\Admin\EventTaskController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GiveawayController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RaceRegistrationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Public\AutoCloseController;
use App\Http\Controllers\Public\DeletionReviewController;
use App\Http\Controllers\Public\EventController as PublicEventController;
use App\Http\Controllers\Public\GiveawayController as PublicGiveawayController;
use Illuminate\Support\Facades\Route;

// La portada es la página pública de eventos; el personal entra por /login.
Route::get('/', [PublicEventController::class, 'index'])->name('home');
// Enlaces ya compartidos.
Route::redirect('eventos', '/');

/*
|--------------------------------------------------------------------------
| Direcciones del sistema anterior que se conservan (cron, sorteos, correo, notas)
|--------------------------------------------------------------------------
*/

Route::get('auto/cierre-dia/{token}', AutoCloseController::class)
    ->middleware('throttle:30,1')
    ->name('auto-close');

Route::get('sorteos/{giveaway}/participar', [PublicGiveawayController::class, 'show'])->name('giveaways.participant');
Route::post('sorteos/{giveaway}/participate', [PublicGiveawayController::class, 'participate'])
    ->middleware('throttle:60,1')
    ->name('giveaways.participate');
Route::get('sorteos/{giveaway}/participar/{participant:folio}/folio', [PublicGiveawayController::class, 'result'])
    ->name('giveaways.result');

Route::middleware('signed')->group(function () {
    Route::get('aprobar-solicitudes/{deletion}', DeletionReviewController::class)->name('deletions.review');
});

Route::get('notas/{service}', [ReportController::class, 'note'])
    ->middleware(['auth', 'permission:services.view'])
    ->name('notes.show');

/*
|--------------------------------------------------------------------------
| Página pública de eventos
|--------------------------------------------------------------------------
*/

Route::prefix('eventos')->name('public-events.')->group(function () {
    Route::get('registro/{attendee:token}', [PublicEventController::class, 'result'])->middleware('throttle:60,1')->name('result');
    Route::get('registro/{attendee:token}/qr', [PublicEventController::class, 'qr'])->middleware('throttle:60,1')->name('qr');
    Route::post('registro/{attendee:token}/pagar', [PublicEventController::class, 'retry'])->middleware('throttle:10,1')->name('retry');

    Route::whereNumber('event')->group(function () {
        Route::get('{event}', [PublicEventController::class, 'show'])->name('show');
        Route::get('{event}/cartel', [PublicEventController::class, 'image'])->name('image');
        Route::get('{event}/partners/{partner}/logo', [PublicEventController::class, 'partnerLogo'])->whereNumber('partner')->scopeBindings()->name('partner-logo');
        Route::post('{event}/registro', [PublicEventController::class, 'register'])->middleware('throttle:10,1')->name('register');
    });
});

/*
|--------------------------------------------------------------------------
| Panel
|--------------------------------------------------------------------------
*/

// Aplica a un recurso los permisos "modulo.view|create|edit|delete".
$crud = fn (string $name, string $controller) => Route::resource($name, $controller)
    ->except('show')
    ->middlewareFor('index', "permission:{$name}.view")
    ->middlewareFor(['create', 'store'], "permission:{$name}.create")
    ->middlewareFor(['edit', 'update'], "permission:{$name}.edit")
    ->middlewareFor('destroy', "permission:{$name}.delete");

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () use ($crud) {

        Route::middleware('permission:dashboard.view')->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
            Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
        });

        /*
        | Servicios y gastos
        */
        Route::get('services/rx/{branch}', [ServiceController::class, 'rx'])
            ->whereNumber('branch')
            ->name('services.rx')
            ->middleware('permission:services.view');
        $crud('services', ServiceController::class);
        $crud('expenses', ExpenseController::class);

        /*
        | Solicitudes de eliminación
        */
        Route::get('delete-requests', [DeletionController::class, 'index'])
            ->name('delete-requests.index')
            ->middleware('permission:delete-requests.view');

        Route::middleware('permission:delete-requests.create')->group(function () {
            Route::post('services/{service}/delete-request', [DeletionController::class, 'service'])->name('services.delete-request');
            Route::post('expenses/{expense}/delete-request', [DeletionController::class, 'expense'])->name('expenses.delete-request');
        });

        Route::middleware('permission:delete-requests.approve')->group(function () {
            Route::post('delete-requests/{deletion}/approve', [DeletionController::class, 'approve'])->name('delete-requests.approve');
            Route::post('delete-requests/{deletion}/reject', [DeletionController::class, 'reject'])->name('delete-requests.reject');
        });

        /*
        | Doctores y participantes de carreras
        */
        $crud('doctors', DoctorController::class);

        Route::get('registrations/stats', [RaceRegistrationController::class, 'stats'])
            ->name('registrations.stats')
            ->middleware('permission:registrations.view');
        $crud('registrations', RaceRegistrationController::class);

        /*
        | Catálogos (solo nombre)
        */
        foreach (array_keys(CatalogController::CATALOGS) as $catalog) {
            $route = fn (string $method, string $uri, string $action, string $permission) => Route::match([$method], rtrim("{$catalog}/{$uri}", '/'), [CatalogController::class, $action])
                ->defaults('catalog', $catalog)
                ->whereNumber('id')
                ->name("{$catalog}.{$action}")
                ->middleware("permission:{$catalog}.{$permission}");

            $route('get', '', 'index', 'view');
            $route('get', 'create', 'create', 'create');
            $route('post', '', 'store', 'create');
            $route('get', '{id}/edit', 'edit', 'edit');
            $route('put', '{id}', 'update', 'edit');
            $route('delete', '{id}', 'destroy', 'delete');
        }

        /*
        | Estadísticas y cierres
        */
        Route::middleware('permission:statistics.view')->group(function () {
            Route::get('statistics/services', [StatisticsController::class, 'services'])->name('statistics.services');
            Route::get('statistics/expenses', [StatisticsController::class, 'expenses'])->name('statistics.expenses');
        });

        Route::get('closures', [ClosureController::class, 'index'])
            ->name('closures.index')
            ->middleware('permission:closures.view');

        /*
        | Reportes PDF
        */
        Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
            Route::get('branches/{branch}', 'branch')->name('branch')->middleware('permission:services.view');
            Route::get('branches/{branch}/expenses', 'branchExpenses')->name('branch-expenses')->middleware('permission:expenses.view');
            Route::get('branches/{branch}/registrations', 'registrations')->name('registrations')->middleware('permission:registrations.view');
            Route::get('type-expenses/{type}', 'typeExpense')->name('type-expense')->middleware('permission:expenses.view');
            Route::get('doctors', 'doctors')->name('doctors')->middleware('permission:doctors.view');
            Route::get('doctors/{doctor}', 'doctor')->name('doctor')->middleware('permission:doctors.view');
            Route::get('doctors/{doctor}/period', 'doctorPeriod')->name('doctor-period')->middleware('permission:doctors.view');
            Route::get('closures/{date}', 'closures')
                ->where('date', '\d{4}-\d{2}-\d{2}')
                ->name('closures')
                ->middleware('permission:closures.view');
        });

        /*
        | Sorteos
        */
        Route::middleware('permission:giveaways.validate')->group(function () {
            Route::get('giveaways/validate', [GiveawayController::class, 'validator'])->name('giveaways.validator');
            Route::get('giveaways/validate/{folio}', [GiveawayController::class, 'find'])->name('giveaways.find');
            Route::post('giveaways/validate', [GiveawayController::class, 'validateParticipant'])->name('giveaways.validate');
        });
        Route::get('giveaways/{giveaway}/participants', [GiveawayController::class, 'participants'])
            ->name('giveaways.participants')
            ->middleware('permission:giveaways.view');
        $crud('giveaways', GiveawayController::class);

        /*
        | Eventos: checklist y asistentes
        */
        $crud('events', EventController::class);
        Route::prefix('events/{event}')->name('events.')->whereNumber('event')->scopeBindings()->group(function () {
            Route::middleware('permission:events.view')->group(function () {
                Route::get('/', [EventController::class, 'show'])->name('show');
                Route::get('image', [EventController::class, 'image'])->name('image');
                Route::get('partners/{partner}/logo', [EventPartnerController::class, 'logo'])->name('partners.logo');
            });

            Route::middleware('permission:events.edit')->group(function () {
                Route::post('tasks', [EventTaskController::class, 'store'])->name('tasks.store');
                Route::put('tasks/{task}', [EventTaskController::class, 'update'])->name('tasks.update');
                Route::delete('tasks/{task}', [EventTaskController::class, 'destroy'])->name('tasks.destroy');

                Route::post('partners', [EventPartnerController::class, 'store'])->name('partners.store');
                Route::put('partners/{partner}', [EventPartnerController::class, 'update'])->name('partners.update');
                Route::delete('partners/{partner}', [EventPartnerController::class, 'destroy'])->name('partners.destroy');

                Route::get('scanner', [EventCheckInController::class, 'show'])->name('checkin.show');
                Route::post('checkin', [EventCheckInController::class, 'store'])->name('checkin.store');
                Route::post('checkin/search', [EventCheckInController::class, 'search'])->name('checkin.search');
                Route::put('attendees/{attendee}/checkin', [EventCheckInController::class, 'update'])->name('checkin.update');
                Route::delete('attendees/{attendee}/checkin', [EventCheckInController::class, 'destroy'])->name('checkin.destroy');

                Route::post('attendees', [EventAttendeeController::class, 'store'])->name('attendees.store');
                Route::put('attendees/{attendee}', [EventAttendeeController::class, 'update'])->name('attendees.update');
                Route::patch('attendees/{attendee}/status', [EventAttendeeController::class, 'status'])->name('attendees.status');
                Route::post('attendees/{attendee}/confirm', [EventAttendeeController::class, 'confirm'])->middleware('throttle:30,1')->name('attendees.confirm');
                Route::delete('attendees/{attendee}', [EventAttendeeController::class, 'destroy'])->name('attendees.destroy');
            });
        });

        /*
        | Seguridad
        */
        $crud('users', UserController::class);
        $crud('roles', RoleController::class);
        $crud('permissions', PermissionController::class);
    });

require __DIR__.'/settings.php';
