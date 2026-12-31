<?php

namespace Tests\Feature;

use App\Mail\EventConfirmedMail;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class PublicEventsTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    private array $payment = [];

    private int $checkoutStatus = 201;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 12:00:00');
        config(['services.mercadopago.access_token' => 'TEST-token', 'services.mercadopago.webhook_secret' => null]);
        Http::preventStrayRequests();
        Http::fake([
            'api.mercadopago.com/checkout/preferences' => fn () => Http::response(['init_point' => 'https://mp.test/pagar'], $this->checkoutStatus),
            'api.mercadopago.com/v1/payments/*' => fn () => Http::response($this->payment, $this->payment ? 200 : 404),
        ]);
    }

    private function event(array $data = [], array $phases = []): Event
    {
        $event = Event::create(['name' => 'Congreso', 'starts_at' => '2027-02-01 09:00', 'price' => 500, 'is_public' => true, ...$data]);
        $event->phases()->createMany($phases);

        return $event;
    }

    private function register(Event $event, float $price = 500, array $data = [])
    {
        return $this->post("/eventos/{$event->id}/registro", ['name' => 'Ana', 'phone' => '6181234567', 'email' => 'ana@example.com', 'profile' => 'orthodontist', 'price' => $price, ...$data]);
    }

    private function notify(string $id, EventAttendee $attendee, string $status = 'approved', float $amount = 500)
    {
        $this->payment = ['id' => $id, 'status' => $status, 'external_reference' => $attendee->token, 'transaction_amount' => $amount, 'currency_id' => 'MXN'];

        return $this->postJson("/api/mercadopago/webhook?data.id={$id}&type=payment", ['type' => 'payment', 'data' => ['id' => $id]]);
    }

    public function test_sin_eventos_la_portada_sigue_abierta(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p->component('public/Events')->has('events', 0));
    }

    public function test_solo_se_ven_los_publicados_y_vigentes(): void
    {
        $public = $this->event();
        $hidden = $this->event(['is_public' => false]);
        $this->event(['starts_at' => '2027-01-01 09:00']);

        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p->component('public/Events')->has('events', 1)->where('events.0.price', 500)->where('events.0.closed', null));
        $this->get("/eventos/{$public->id}")->assertInertia(fn (Page $p) => $p->component('public/EventDetail')->where('event.id', $public->id)->where('event.payable', true));
        $public->update(['ends_at' => '2027-02-01 14:00']);
        $this->get("/eventos/{$public->id}")->assertInertia(fn (Page $p) => $p->where('event.time', '9:00 AM a 2:00 PM')->where('event.starts_iso', '2027-02-01T09:00:00-06:00'));
        $this->get("/eventos/{$hidden->id}")->assertNotFound();
        $this->get("/eventos/{$hidden->id}/cartel")->assertNotFound();
        $this->register($hidden)->assertNotFound();
    }

    public function test_los_que_ya_pasaron_salen_como_concluidos_y_sin_venta(): void
    {
        $old = $this->event(['starts_at' => '2026-12-01 09:00']);
        $past = $this->event(['starts_at' => '2027-01-08 09:00', 'ends_at' => '2027-01-09 14:00']);
        $running = $this->event(['starts_at' => '2027-01-10 09:00', 'ends_at' => '2027-01-10 14:00']);
        $this->event(['starts_at' => '2026-12-01 09:00', 'is_public' => false]);

        $this->get('/')->assertInertia(fn (Page $p) => $p
            ->has('events', 1)->where('events.0.id', $running->id)->where('events.0.closed', 'La venta ya cerró.')
            ->has('ended', 2)->where('ended.0.id', $past->id)->where('ended.1.id', $old->id)->where('ended.0.closed', 'Evento concluido'));
        $this->get("/eventos/{$past->id}")->assertOk()->assertInertia(fn (Page $p) => $p->where('event.ended', true));
        $this->register($past)->assertNotFound();
        $this->assertDatabaseCount('event_attendees', 0);
    }

    public function test_el_precio_depende_del_momento_de_venta(): void
    {
        $event = $this->event([], [
            ['name' => 'Preventa', 'price' => 300, 'starts_at' => '2027-01-05 00:00', 'ends_at' => '2027-01-15 00:00'],
            ['name' => 'General', 'price' => 450, 'starts_at' => '2027-01-20 00:00', 'ends_at' => '2027-01-25 00:00'],
        ]);

        $this->register($event, 500)->assertSessionHasErrors('sale');
        $this->register($event, 300)->assertRedirect('https://mp.test/pagar');
        $attendee = EventAttendee::sole();
        $this->assertSame(['pending', 300.0, 'Preventa'], [$attendee->status, $attendee->amount, $attendee->phase]);
        Http::assertSent(fn (Request $r) => $r['items'][0]['unit_price'] == 300 && $r['external_reference'] === $attendee->token && ! isset($r['back_urls']));

        $this->travelTo('2027-01-17 12:00:00');
        $this->get('/')->assertInertia(fn (Page $p) => $p->where('events.0.closed', fn ($v) => str_starts_with($v, 'La venta abre')));
        $this->register($event, 500)->assertSessionHasErrors('sale');
        $this->travelTo('2027-01-21 12:00:00');
        $this->get('/')->assertInertia(fn (Page $p) => $p->where('events.0.price', 450)->where('events.0.phases.0.state', 'past'));
        $this->travelTo('2027-01-26 12:00:00');
        $this->register($event, 500)->assertSessionHasErrors(['sale' => 'La venta ya terminó.']);
    }

    public function test_con_https_manda_regreso_y_aviso(): void
    {
        URL::forceScheme('https');
        $this->register($this->event());
        Http::assertSent(fn (Request $r) => str_starts_with($r['notification_url'], 'https://') && str_ends_with($r['notification_url'], '/api/mercadopago/webhook') && $r['auto_return'] === 'approved');
    }

    public function test_el_aviso_confirma_consultando_a_mercado_pago(): void
    {
        $this->register($this->event());
        $attendee = EventAttendee::sole();

        // Un aviso inventado no marca nada: Mercado Pago no conoce ese pago.
        $this->postJson('/api/mercadopago/webhook', ['type' => 'payment', 'data' => ['id' => '99']])->assertOk();
        $this->notify('10', $attendee, 'rejected')->assertOk();
        $this->assertSame('pending', $attendee->refresh()->status);

        $this->notify('11', $attendee)->assertOk();
        $this->notify('11', $attendee)->assertOk();
        $attendee->refresh();
        $this->assertSame(['paid', 'mercado_pago', '11', null, null], [$attendee->status, $attendee->payment_method, $attendee->mp_payment_id, $attendee->hold_until, $attendee->notes]);

        $this->notify('12', $attendee)->assertOk();
        $this->assertStringContainsString('duplicado', $attendee->refresh()->notes);
        $this->assertSame('11', $attendee->mp_payment_id);

        $this->notify('11', $attendee, 'refunded')->assertOk();
        $this->assertSame('interested', $attendee->refresh()->status);
    }

    public function test_con_clave_secreta_el_aviso_debe_venir_firmado(): void
    {
        config(['services.mercadopago.webhook_secret' => 'clave']);
        $this->register($this->event());
        $attendee = EventAttendee::sole();
        $sign = fn (string $id, string $secret) => ['x-request-id' => 'abc', 'x-signature' => 'ts=1700000000,v1='.hash_hmac('sha256', "id:{$id};request-id:abc;ts:1700000000;", $secret)];

        $this->notify('51', $attendee)->assertUnauthorized();
        $this->withHeaders($sign('51', 'otra'))->notify('51', $attendee)->assertUnauthorized();
        $this->withHeaders($sign('50', 'clave'))->notify('51', $attendee)->assertUnauthorized();
        $this->assertSame('pending', $attendee->refresh()->status);

        $this->withHeaders($sign('51', 'clave'))->notify('51', $attendee)->assertOk();
        $this->assertSame('paid', $attendee->refresh()->status);
    }

    public function test_al_regresar_se_confirma_sin_esperar_el_aviso(): void
    {
        $this->register($this->event());
        $attendee = EventAttendee::sole();
        $this->get("/eventos/registro/{$attendee->token}")->assertInertia(fn (Page $p) => $p->where('attendee.status', 'pending'));

        $this->payment = ['status' => 'approved', 'external_reference' => $attendee->token, 'transaction_amount' => 500, 'currency_id' => 'MXN'];
        $this->get("/eventos/registro/{$attendee->token}?payment_id=15&status=approved")
            ->assertInertia(fn (Page $p) => $p->component('public/EventResult')->where('attendee.status', 'paid')
                ->where('attendee.name', 'Ana')->where('attendee.folio', 'CON-0001')->where('event.name', 'Congreso')->where('event.image_url', null));
        $this->get('/eventos/registro/otro')->assertNotFound();
    }

    public function test_cupo_y_lugares_que_no_se_pagaron(): void
    {
        $event = $this->event(['capacity' => 1]);
        $this->register($event)->assertRedirect('https://mp.test/pagar');
        $first = EventAttendee::sole();
        $this->register($event)->assertSessionHasErrors(['sale' => 'Cupo lleno.']);
        // Quien ya apartó puede reintentar aunque el cupo esté lleno.
        $this->post("/eventos/registro/{$first->token}/pagar")->assertRedirect('https://mp.test/pagar');

        $this->travel(41)->minutes();
        $this->register($event)->assertRedirect('https://mp.test/pagar');
        $this->assertSame('interested', $first->refresh()->status);
        $this->post("/eventos/registro/{$first->token}/pagar")->assertSessionHasErrors('sale');

        // Un pago que llega tarde sí se cobró: se registra aunque exceda el cupo.
        $this->notify('20', $first);
        $this->assertSame('paid', $first->refresh()->status);
    }

    public function test_sin_costo_queda_confirmado_sin_mercado_pago(): void
    {
        config(['services.mercadopago.access_token' => null]);
        $this->register($this->event(['price' => 0]), 0)->assertRedirect('/eventos/registro/'.EventAttendee::sole()->token);
        $this->assertSame('paid', EventAttendee::sole()->status);
        Http::assertNothingSent();

        $paid = $this->event();
        $this->get("/eventos/{$paid->id}")->assertInertia(fn (Page $p) => $p->where('event.closed', null)->where('event.payable', false));
        $this->register($paid)->assertSessionHasErrors('sale');
        $this->assertSame(1, EventAttendee::count());
    }

    public function test_si_falla_mercado_pago_no_se_aparta_lugar(): void
    {
        $this->checkoutStatus = 500;
        $event = $this->event();
        $this->register($event)->assertSessionHasErrors('sale');
        $this->register($event, 500, ['phone' => '12', 'email' => 'x'])->assertSessionHasErrors(['phone', 'email']);
        $this->register($event, 500, ['profile' => ''])->assertSessionHasErrors('profile');
        $this->register($event, 500, ['profile' => 'otro'])->assertSessionHasErrors('profile');
        $this->assertSame(0, EventAttendee::count());

        $this->checkoutStatus = 201;
        $this->register($event);
        $this->assertSame('orthodontist', EventAttendee::sole()->profile);
    }

    public function test_la_confirmacion_llega_una_vez_y_solo_al_pagar(): void
    {
        Mail::fake();
        $this->register($this->event(['location' => 'Hotel']));
        $attendee = EventAttendee::sole();
        Mail::assertNothingSent();

        $this->notify('30', $attendee);
        $this->notify('30', $attendee);
        Mail::assertSentCount(1);
        Mail::assertSent(EventConfirmedMail::class, function (EventConfirmedMail $mail) use ($attendee) {
            $mail->assertHasTo('ana@example.com')->assertSeeInHtml($attendee->refresh()->folio)->assertSeeInHtml('$500.00')->assertSeeInHtml("/eventos/registro/{$attendee->token}");

            return true;
        });
        $this->get("/eventos/registro/{$attendee->token}")->assertInertia(fn (Page $p) => $p
            ->where('attendee.emailed_to', 'ana@example.com')
            ->where('attendee.whatsapp_url', fn ($url) => str_starts_with($url, 'https://wa.me/?text=') && str_contains($url, $attendee->refresh()->folio)));

        // Sin costo se confirma al registrarse.
        $this->register($this->event(['price' => 0]), 0);
        Mail::assertSentCount(2);
    }

    public function test_el_folio_es_consecutivo_por_evento_y_solo_al_pagar(): void
    {
        $this->buildClinic();
        [$a, $b] = [$this->event(['name' => 'Congreso de Ortodoncia 2027']), $this->event(['name' => 'Curso Óseo'])];
        $buy = function (Event $event, string $payment): EventAttendee {
            $this->register($event);
            $attendee = EventAttendee::query()->latest('id')->firstOrFail();
            $this->assertNull($attendee->folio);
            $this->get("/eventos/registro/{$attendee->token}")->assertInertia(fn (Page $p) => $p->where('attendee.folio', null));
            $this->notify($payment, $attendee)->assertOk();

            return $attendee->refresh();
        };

        $first = $buy($a, '41');
        $this->assertSame('CO-0001', $first->folio);
        $this->get("/eventos/registro/{$first->token}")->assertInertia(fn (Page $p) => $p->where('attendee.folio', $first->folio));
        // Otro evento con las mismas iniciales no repite folios.
        $this->assertSame('CO2-0001', $buy($b, '42')->folio);
        // Renombrar el evento no cambia sus iniciales.
        $a->refresh()->update(['name' => 'Simposio Anual']);

        // En el panel también, y editar no lo cambia.
        $this->actingAs($this->admin);
        $url = "/admin/events/{$a->id}/attendees";
        $person = ['name' => 'Luis', 'phone' => '6181234567', 'status' => 'interested', 'amount' => 0];
        $this->post($url, $person);
        $second = $a->attendees()->where('name', 'Luis')->sole();
        $this->assertNull($second->folio);
        $this->patch("{$url}/{$second->id}/status", ['status' => 'paid']);
        $this->put("{$url}/{$second->id}", [...$person, 'status' => 'paid']);
        $this->assertSame('CO-0002', $second->refresh()->folio);
        $this->get("/admin/events/{$a->id}")->assertInertia(fn (Page $p) => $p->where('attendees.1.folio', $second->folio));

        // El folio de un asistente eliminado no se vuelve a usar.
        $second->delete();
        $this->assertSame('CO-0003', $buy($a, '43')->folio);
    }

    public function test_el_qr_se_quema_una_sola_vez(): void
    {
        $this->buildClinic();
        [$event, $other] = [$this->event(), $this->event()];
        $this->register($event);
        $attendee = EventAttendee::sole();
        $this->get("/eventos/registro/{$attendee->token}/qr")->assertNotFound();

        $url = "/admin/events/{$event->id}/checkin";
        $code = "https://imax.test/eventos/registro/{$attendee->token}";
        $this->postJson($url, ['code' => $code])->assertUnauthorized();
        $this->actingAs($this->encargado)->postJson($url, ['code' => $code])->assertForbidden();
        $this->actingAs($this->admin)->postJson($url, ['code' => $code])->assertJson(['result' => 'unpaid']);

        $this->notify('61', $attendee);
        $png = $this->get("/eventos/registro/{$attendee->token}/qr")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame('image/png', getimagesizefromstring($png->getContent())['mime']);

        $this->postJson("/admin/events/{$other->id}/checkin", ['code' => $code])->assertJson(['result' => 'other_event']);
        $this->assertNull($attendee->refresh()->checked_in_at);
        $this->postJson($url, ['code' => $code])->assertJson(['result' => 'ok', 'attendee' => ['name' => 'Ana', 'folio' => 'CON-0001'], 'counts' => ['entered' => 1, 'paid' => 1]]);
        $this->postJson($url, ['code' => $code])->assertJson(['result' => 'used', 'counts' => ['entered' => 1]]);
        $this->postJson($url, ['code' => 'CON-0001'])->assertJson(['result' => 'used']);
        $this->postJson($url, ['code' => 'CON-9999'])->assertJson(['result' => 'unknown', 'attendee' => null]);
        $this->postJson($url, ['code' => ''])->assertJsonValidationErrors('code');

        // Quitar la entrada permite usarlo de nuevo; también sirve escribir el folio.
        $this->get("/admin/events/{$event->id}/scanner")->assertInertia(fn (Page $p) => $p->component('admin/events/Scanner')->where('counts.entered', 1));
        $this->delete("/admin/events/{$other->id}/attendees/{$attendee->id}/checkin")->assertNotFound();
        $this->delete("/admin/events/{$event->id}/attendees/{$attendee->id}/checkin")->assertRedirect();
        $this->postJson($url, ['code' => 'con-0001'])->assertJson(['result' => 'ok']);

        // Sin QR se busca a la persona y se ve si ya pagó.
        $event->attendees()->create(['name' => 'Eva', 'phone' => '618 765-4321', 'email' => 'eva@example.com', 'status' => 'pending', 'amount' => 500]);
        $other->attendees()->create(['name' => 'Ana de otro', 'phone' => '1', 'email' => 'ana@example.com', 'status' => 'paid', 'amount' => 0]);
        $find = fn (string $q) => $this->postJson("{$url}/search", ['q' => $q]);
        $find('ANA@example.com')->assertJsonCount(1, 'attendees')->assertJson(['attendees' => [['name' => 'Ana', 'status' => 'paid', 'folio' => 'CON-0001']]]);
        $this->assertNotNull($find('con-0001')->json('attendees.0.checked_in_at'));
        $find('6187654321')->assertJsonCount(1, 'attendees')->assertJson(['attendees' => [['name' => 'Eva', 'status' => 'pending', 'folio' => null, 'checked_in_at' => null]]]);
        $find('%%%')->assertJsonCount(0, 'attendees');
        $find('ab')->assertJsonValidationErrors('q');
        $this->actingAs($this->encargado)->postJson("{$url}/search", ['q' => 'ana@example.com'])->assertForbidden();
        $this->actingAs($this->admin);

        // Quien se cobra en el panel también tiene QR.
        $panel = $event->attendees()->create(['name' => 'Luis', 'phone' => '6181234567', 'status' => 'paid', 'amount' => 0]);
        $this->get("/eventos/registro/{$panel->token}/qr")->assertOk();
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p
            ->where('attendees.1.name', 'Eva')->where('attendees.1.ticket_url', null)
            ->where('attendees.2.name', 'Luis')->where('attendees.2.ticket_url', "/eventos/registro/{$panel->token}"));
    }

    public function test_la_asistencia_es_aparte_del_pago(): void
    {
        $this->buildClinic();
        $event = $this->event();
        [$paid, $pending] = array_map(fn ($status) => $event->attendees()->create(['name' => $status, 'phone' => '6181234567', 'status' => $status, 'amount' => 0]), ['paid', 'pending']);
        $url = fn (EventAttendee $a) => "/admin/events/{$event->id}/attendees/{$a->id}/checkin";

        $this->actingAs($this->encargado)->put($url($paid))->assertForbidden();
        $this->actingAs($this->admin)->put($url($pending));
        $this->assertNull($pending->refresh()->checked_in_at);

        $this->put($url($paid));
        $entered = $paid->refresh()->checked_in_at;
        $this->assertNotNull($entered);
        $this->assertSame('paid', $paid->status);
        // Marcarlo otra vez conserva la hora, y su QR ya cuenta como usado.
        $this->travel(5)->minutes();
        $this->put($url($paid));
        $this->assertEquals($entered, $paid->refresh()->checked_in_at);
        $this->postJson("/admin/events/{$event->id}/checkin", ['code' => $paid->folio])->assertJson(['result' => 'used']);

        $page = "/admin/events/{$event->id}";
        $this->get($page)->assertInertia(fn (Page $p) => $p->where('event.ended', false)->whereNot('attendees.0.checked_in_at', null)->where('attendees.1.checked_in_at', null));
        $this->travelTo('2027-02-02 12:00:00');
        $this->get($page)->assertInertia(fn (Page $p) => $p->where('event.ended', true));
        $this->delete($url($paid));
        $this->assertNull($paid->refresh()->checked_in_at);
    }

    public function test_iniciales_del_folio(): void
    {
        foreach (['Congreso' => 'CON', 'Jornada de la Ética y el Óvalo' => 'JEO', 'Encuentro Virtual' => 'EV2', '2027' => 'E', 'A b c d e f g h' => 'BCDFG'] as $name => $prefix) {
            $this->assertSame($prefix, (new Event(['name' => (string) $name]))->newFolioPrefix());
        }
    }

    public function test_si_el_correo_falla_el_pago_vale(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP caído'));
        $this->register($this->event());
        $attendee = EventAttendee::sole();
        $this->notify('31', $attendee)->assertOk();
        $this->assertSame(['paid', null], [$attendee->refresh()->status, $attendee->emailed_at]);
    }

    public function test_el_panel_reenvia_la_confirmacion(): void
    {
        $this->buildClinic();
        Mail::fake();
        $event = $this->event();
        $paid = $event->attendees()->create(['name' => 'Luis', 'phone' => '+52 1 618 123 4567', 'email' => 'luis@example.com', 'status' => 'paid', 'amount' => 0]);
        $pending = $event->attendees()->create(['name' => 'Eva', 'phone' => '123', 'email' => 'eva@example.com', 'status' => 'pending', 'amount' => 0]);
        $url = fn (EventAttendee $a) => "/admin/events/{$event->id}/attendees/{$a->id}/confirm";

        $this->post($url($paid))->assertRedirect('/login');
        $this->actingAs($this->encargado)->post($url($paid))->assertForbidden();
        $this->actingAs($this->admin)->post($url($paid));
        $this->post($url($pending));
        Mail::assertSentCount(1);
        $this->assertNotNull($paid->refresh()->emailed_at);
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p
            ->where('attendees.0.whatsapp_url', null)
            ->where('attendees.1.whatsapp_url', fn ($link) => str_starts_with($link, 'https://wa.me/526181234567?text=')));
    }

    public function test_el_panel_guarda_momentos_de_venta_y_formas_de_pago(): void
    {
        $this->buildClinic();
        $this->actingAs($this->admin);
        $data = ['name' => 'Curso', 'starts_at' => '2027-02-01T09:00', 'price' => 500, 'is_public' => '1'];
        $phase = ['name' => 'Preventa', 'price' => 300, 'starts_at' => '2027-01-05T00:00', 'ends_at' => '2027-01-15T00:00'];

        $this->post('/admin/events', [...$data, 'phases' => [[...$phase, 'ends_at' => '2027-01-01T00:00']]])->assertSessionHasErrors('phases.0.ends_at');
        $this->post('/admin/events', [...$data, 'phases' => [$phase]])->assertSessionHasNoErrors();
        $event = Event::sole();
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p->where('event.current_price', 300)->where('event.phases.0.current', true)->has('event.public_url'));
        $this->get("/admin/events/{$event->id}/edit")->assertInertia(fn (Page $p) => $p->where('event.phases.0.name', 'Preventa')->where('event.is_public', true));

        $url = "/admin/events/{$event->id}/attendees";
        $person = ['name' => 'Luis', 'phone' => '6181234567', 'status' => 'paid', 'amount' => 300];
        $this->post($url, $person)->assertSessionHasErrors('payment_method');
        $this->post($url, [...$person, 'payment_method' => 'mercado_pago'])->assertSessionHasErrors('payment_method');
        foreach (['card', 'transfer', 'cash'] as $method) {
            $this->post($url, [...$person, 'payment_method' => $method])->assertSessionHasNoErrors();
        }
        $this->assertSame(['card', 'transfer', 'cash'], EventAttendee::orderBy('id')->pluck('payment_method')->all());
        $this->assertSame('Preventa', EventAttendee::firstOrFail()->phase);

        $this->post($url, [...$person, 'status' => 'pending'])->assertSessionHasNoErrors();
        $pending = EventAttendee::where('status', 'pending')->sole();
        $this->patch("{$url}/{$pending->id}/status", ['status' => 'paid'])->assertSessionHasErrors('payment_method');
    }
}
