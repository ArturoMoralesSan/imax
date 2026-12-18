<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\Race;
use App\Models\RaceRegistration;
use App\Models\Study;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClinic();
    }

    public function test_abren_todas_las_pantallas_y_reportes(): void
    {
        $doctor = $this->createDoctor();
        $service = $this->createService(['doctor_id' => $doctor->id]);
        $expense = Expense::create(['branch_id' => $this->centro->id, 'type_expense_id' => $this->type->id, 'amount' => 50, 'person_name' => 'X', 'date' => today()]);
        $race = Race::create(['name' => 'Carrera', 'slug' => 'carrera']);
        $this->post('/admin/registrations', ['race_id' => $race->id, 'branch_id' => $this->centro->id, 'name' => 'Corredora Uno', 'sex' => array_key_first(RaceRegistration::SEXES), 'size' => RaceRegistration::SIZES[0], 'type' => array_key_first(RaceRegistration::TYPES), 'cost' => 250])->assertSessionHasNoErrors();
        $registration = RaceRegistration::firstOrFail();

        $pages = [
            'dashboard', 'services', 'services/create', "services/{$service->id}/edit", 'expenses', 'expenses/create', "expenses/{$expense->id}/edit",
            'doctors', 'doctors/create', "doctors/{$doctor->id}/edit", 'delete-requests', 'closures', 'statistics/services', 'statistics/expenses',
            'registrations', 'registrations/create', 'registrations/stats', "registrations/{$registration->id}/edit",
            'branches', 'branches/create', "branches/{$this->centro->id}/edit", 'studies', 'payments', 'type-expenses', 'races',
            'giveaways', 'giveaways/create', 'giveaways/validate', 'users', 'users/create', "users/{$this->encargado->id}/edit", 'roles', 'roles/create', 'permissions', 'permissions/create',
        ];
        foreach ($pages as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }

        $reports = [
            "branches/{$this->centro->id}", "branches/{$this->centro->id}/expenses", "branches/{$this->centro->id}/registrations",
            "type-expenses/{$this->type->id}", 'doctors', "doctors/{$doctor->id}", "doctors/{$doctor->id}/period",
        ];
        foreach ($reports as $report) {
            $this->assertStringStartsWith('%PDF', $this->get("/admin/reports/{$report}")->assertOk()->getContent(), $report);
        }
    }

    public function test_el_panel_suma_por_sucursal(): void
    {
        $this->createService(['payments' => [['id' => $this->cash->id, 'cost' => 500], ['id' => $this->card->id, 'cost' => 100]]]);
        $this->createService(['branch_id' => $this->norte->id, 'payments' => [['id' => $this->cash->id, 'cost' => 70]]]);

        $this->get('/admin/dashboard')->assertInertia(fn (Page $p) => $p->component('admin/Dashboard')->where('totals.income', 670)->where('totals.services', 2)->where('today.income', 670)->has('chart', 15)->where('chart.14.total', 670)->has('perBranch', 2));
        $this->actingAs($this->encargado)->get('/admin/dashboard')
            ->assertInertia(fn (Page $p) => $p->where('totals.income', 600)->where('totals.services', 1)->has('byPayment', 2)->where('today', null)->where('perBranch', [])->where('chart', [])->where('topDoctors', []));
        $this->actingAs($this->admin)->get('/admin/statistics/services?payment_id='.$this->cash->id)->assertInertia(fn (Page $p) => $p->where('total', 570));
    }

    public function test_un_catalogo_en_uso_no_se_borra(): void
    {
        $this->createService();
        $this->delete("/admin/studies/{$this->study->id}")->assertRedirect();
        $this->delete("/admin/branches/{$this->centro->id}")->assertRedirect();
        $this->assertModelExists($this->study);
        $this->assertModelExists($this->centro);

        $unused = Study::create(['name' => 'Sin uso', 'key_name' => 'sin-uso']);
        $this->delete("/admin/studies/{$unused->id}");
        $this->assertModelMissing($unused);

        $this->post('/admin/branches', ['name' => 'Nueva Sede', 'ending' => false])->assertSessionHasNoErrors();
        $this->assertSame('nueva-sede', Branch::latest('id')->first()->key_name);
        $this->post('/admin/branches', ['name' => 'Nueva Sede', 'ending' => false])->assertSessionHasErrors('name');
    }

    public function test_borrar_un_doctor_conserva_sus_servicios(): void
    {
        $doctor = $this->createDoctor();
        $service = $this->createService(['doctor_id' => $doctor->id]);
        $this->delete("/admin/doctors/{$doctor->id}");

        $this->assertSame(0, Doctor::count());
        $this->assertNull($service->refresh()->doctor_id);
    }

    public function test_el_encargado_solo_ve_los_doctores_de_su_sucursal(): void
    {
        $shared = $this->createDoctor();
        $other = $this->createDoctor();
        $own = $this->createDoctor();
        $own->update(['branch_id' => $this->centro->id]);
        $shared->update(['branch_id' => $this->centro->id]);
        $this->createService(['doctor_id' => $shared->id]);
        $this->createService(['doctor_id' => $shared->id, 'branch_id' => $this->norte->id]);
        $this->createService(['doctor_id' => $other->id, 'branch_id' => $this->norte->id]);

        $this->get('/admin/doctors')->assertInertia(fn (Page $p) => $p->has('doctors.data', 3)->where('doctors.data.0.count_services', 2));

        $this->actingAs($this->encargado);
        $this->get('/admin/doctors')->assertInertia(fn (Page $p) => $p
            ->has('doctors.data', 2)
            ->where('doctors.data.0.id', $shared->id)
            ->where('doctors.data.0.count_services', 1)
            ->where('doctors.data.0.can_delete', false)
            ->where('doctors.data.1.id', $own->id)
            ->where('doctors.data.1.can_delete', true));
        $this->get("/admin/doctors?branch_id={$this->norte->id}")->assertInertia(fn (Page $p) => $p->has('doctors.data', 2));

        $this->get("/admin/doctors/{$other->id}/edit")->assertForbidden();
        $this->put("/admin/doctors/{$other->id}", [])->assertForbidden();
        $this->get("/admin/reports/doctors/{$other->id}")->assertForbidden();
        $this->get("/admin/reports/doctors/{$other->id}/period")->assertForbidden();
        $this->get("/admin/reports/doctors/{$shared->id}")->assertOk();
        $this->delete("/admin/doctors/{$shared->id}")->assertForbidden();
        $this->delete("/admin/doctors/{$own->id}")->assertRedirect();
        $this->assertModelMissing($own);
    }

    public function test_el_encargado_cuenta_solo_los_participantes_de_su_sucursal(): void
    {
        $race = Race::create(['name' => 'Carrera', 'slug' => 'carrera']);
        foreach ([$this->centro, $this->norte] as $branch) {
            $this->actingAs($this->admin)->post('/admin/registrations', ['race_id' => $race->id, 'branch_id' => $branch->id, 'name' => 'Corredora Uno', 'sex' => array_key_first(RaceRegistration::SEXES), 'size' => RaceRegistration::SIZES[0], 'type' => array_key_first(RaceRegistration::TYPES), 'cost' => 250])->assertSessionHasNoErrors();
        }

        $this->get('/admin/races')->assertInertia(fn (Page $p) => $p->where('items.data.0.uses_count', 2));
        $this->actingAs($this->encargado)->get('/admin/races')->assertInertia(fn (Page $p) => $p->where('items.data.0.uses_count', 1));
    }

    public function test_un_encargado_necesita_sucursal(): void
    {
        $data = ['name' => 'Nuevo', 'username' => 'nuevo', 'email' => 'nuevo@example.com', 'password' => 'Secreta123', 'password_confirmation' => 'Secreta123', 'is_active' => true];

        $this->actingAs($this->admin)->post('/admin/users', [...$data, 'role' => 'encargado', 'branch_id' => null])->assertSessionHasErrors('branch_id');
        $this->post('/admin/users', [...$data, 'role' => 'sorteos', 'branch_id' => null])->assertSessionHasNoErrors();
    }

    public function test_sin_permiso_no_hay_acceso(): void
    {
        $this->actingAs($this->encargado);
        foreach (['users', 'roles', 'permissions', 'giveaways', 'statistics/services', 'statistics/expenses', 'closures'] as $page) {
            $this->get("/admin/{$page}")->assertForbidden();
        }
        $this->get("/admin/reports/branches/{$this->norte->id}")->assertForbidden();
    }
}
