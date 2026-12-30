<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_son_los_eventos_y_el_panel_pide_sesion()
    {
        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p->component('public/Events')->where('eventsUrl', '/'));
        $this->get('/eventos')->assertRedirect('/');
        $this->get('/login')->assertOk();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_con_sesion_login_lleva_al_panel()
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/admin/dashboard');
    }
}
