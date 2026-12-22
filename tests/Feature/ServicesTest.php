<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClinic();
    }

    public function test_el_folio_es_consecutivo_por_sucursal(): void
    {
        $this->assertSame('C000001', $this->createService()->folio);
        $this->assertSame('C000002', $this->createService()->folio);
        $this->assertSame('N000001', $this->createService(['branch_id' => $this->norte->id])->folio);
    }

    public function test_las_placas_se_descuentan_del_ultimo_servicio(): void
    {
        $this->createService(['rx_prev' => 100, 'no_rx' => 3]);
        $this->getJson("/admin/services/rx/{$this->centro->id}")->assertExactJson(['rx' => 97]);

        // Aunque se envíe otro número, cuentan las que quedaban.
        $this->assertSame(97, $this->createService(['rx_prev' => 500, 'print' => 'No', 'no_rx' => null])->last_rx);
        $this->getJson("/admin/services/rx/{$this->centro->id}")->assertExactJson(['rx' => 97]);
    }

    public function test_guarda_estudios_repetidos_y_varios_pagos(): void
    {
        $service = $this->createService([
            'studies' => [$this->study->id, $this->study->id],
            'payments' => [['id' => $this->cash->id, 'cost' => 100.5], ['id' => $this->card->id, 'cost' => 200]],
        ]);

        $this->assertCount(2, $service->studies);
        $this->assertEquals(300.5, $service->cost);
        $this->assertSame(today()->toDateString(), $service->date->toDateString());
        $this->assertEquals([now()->year, now()->month], [$service->year, $service->month]);
    }

    public function test_valida_los_datos(): void
    {
        $this->actingAs($this->admin)->post('/admin/services', $this->serviceData([
            'patient' => '',
            'studies' => array_fill(0, 5, $this->study->id),
            'payments' => [['id' => $this->cash->id, 'cost' => 1], ['id' => $this->cash->id, 'cost' => 2]],
            'no_rx' => null,
        ]))->assertSessionHasErrors(['patient', 'studies', 'payments.0.id', 'no_rx']);
    }

    public function test_editar_conserva_folio_y_fecha(): void
    {
        $service = $this->createService();

        $this->put("/admin/services/{$service->id}", $this->serviceData([
            'patient' => 'Otro', 'print' => 'No', 'payments' => [['id' => $this->card->id, 'cost' => 80]],
        ]))->assertSessionHasNoErrors();

        $fresh = Service::find($service->id);
        $this->assertSame($service->folio, $fresh->folio);
        $this->assertSame('Otro', $fresh->patient);
        $this->assertEquals(80, $fresh->cost);
        $this->assertEquals(0, $fresh->no_rx);
    }

    public function test_el_encargado_solo_trabaja_en_su_sucursal(): void
    {
        $other = $this->createService(['branch_id' => $this->norte->id]);
        $this->createService();

        $this->actingAs($this->encargado);
        $this->get('/admin/services?branch_id='.$this->norte->id)
            ->assertInertia(fn (Page $p) => $p->component('admin/services/Index')->has('services.data', 1)->where('services.data.0.branch', 'Centro')->has('branches', 1));
        $this->post('/admin/services', $this->serviceData(['branch_id' => $this->norte->id]))->assertForbidden();
        $this->put("/admin/services/{$other->id}", $this->serviceData())->assertForbidden();
        $this->get("/admin/services/{$other->id}/edit")->assertForbidden();
        $this->get("/admin/services/rx/{$this->norte->id}")->assertForbidden();
        $this->get("/notas/{$other->id}")->assertForbidden();
    }

    public function test_la_nota_requiere_sesion(): void
    {
        $service = $this->createService();
        $this->get("/notas/{$service->id}")->assertOk()->assertViewIs('notes.ticket')->assertSee('Folio')->assertSee('Vendedor: ')->assertSee('Cant');

        auth()->logout();
        $this->get("/notas/{$service->id}")->assertRedirect('/login');
    }
}
