<?php

namespace Tests\Feature\Concerns;

use App\Models\Branch;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Study;
use App\Models\TypeExpense;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait BuildsClinic
{
    protected Branch $centro;

    protected Branch $norte;

    protected User $admin;

    protected User $encargado;

    protected Study $study;

    protected Payment $cash;

    protected Payment $card;

    protected TypeExpense $type;

    protected function buildClinic(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->centro = Branch::create(['name' => 'Centro', 'key_name' => 'centro', 'ending' => 1]);
        $this->norte = Branch::create(['name' => 'Norte', 'key_name' => 'norte', 'ending' => 1]);
        $this->study = Study::create(['name' => 'Panorámica', 'key_name' => 'panoramica']);
        $this->cash = Payment::create(['name' => 'Efectivo', 'key_name' => 'efectivo']);
        $this->card = Payment::create(['name' => 'Tarjeta', 'key_name' => 'tarjeta-debito-credito']);
        $this->type = TypeExpense::create(['name' => 'Papelería', 'key_name' => 'papeleria']);

        $this->admin = $this->userWithRole('SuperAdmin');
        $this->encargado = $this->userWithRole('encargado', $this->centro);
    }

    protected function userWithRole(string $role, ?Branch $branch = null): User
    {
        $user = User::factory()->create(['branch_id' => $branch?->id, 'is_active' => true]);
        $user->assignRole($role);

        return $user;
    }

    protected function serviceData(array $overrides = []): array
    {
        return [
            'branch_id' => $this->centro->id,
            'rx_prev' => 100,
            'patient' => 'Paciente de Prueba',
            'doctor_id' => null,
            'studies' => [$this->study->id],
            'payments' => [['id' => $this->cash->id, 'cost' => 350]],
            'print' => 'Sí',
            'no_rx' => 2,
            ...$overrides,
        ];
    }

    protected function createService(array $overrides = []): Service
    {
        $this->actingAs($this->admin)->post('/admin/services', $this->serviceData($overrides))->assertSessionHasNoErrors();

        return Service::query()->latest('id')->firstOrFail();
    }

    protected function createDoctor(): Doctor
    {
        return Doctor::create(['name' => 'Ana', 'last_name' => 'López', 'address' => 'Calle 1', 'cp' => '34000', 'email' => 'ana@example.com', 'tel' => '6180000000']);
    }
}
