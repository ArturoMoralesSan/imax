<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\Link;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClinic();
        $this->folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'imax-events-'.uniqid();
        config(['imax.events_path' => $this->folder]);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function createEvent(array $overrides = []): Event
    {
        $this->post('/admin/events', ['name' => 'Congreso', 'starts_at' => '2027-02-01T09:00', 'price' => 500, ...$overrides])->assertSessionHasNoErrors();

        return Event::query()->latest('id')->firstOrFail();
    }

    private function png(): UploadedFile
    {
        // PNG de 1x1: no depende de la extensión GD.
        return UploadedFile::fake()->createWithContent('cartel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_subir_reemplazar_y_borrar_un_evento_con_cartel(): void
    {
        $event = $this->createEvent(['image' => $this->png()]);
        $old = $event->image;
        $this->assertFileExists("{$this->folder}/{$old}");
        $this->get("/admin/events/{$event->id}/image")->assertOk()->assertHeader('Content-Type', 'image/png');
        foreach (['', '/create', "/{$event->id}", "/{$event->id}/edit"] as $page) {
            $this->get("/admin/events{$page}")->assertOk();
        }

        $data = ['_method' => 'put', 'name' => 'Otro', 'starts_at' => '2027-02-01T09:00', 'price' => ''];
        $this->post("/admin/events/{$event->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame($old, $event->refresh()->image);
        $this->post("/admin/events/{$event->id}", [...$data, 'image' => $this->png()])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist("{$this->folder}/{$old}");

        $new = $event->refresh()->image;
        $this->delete("/admin/events/{$event->id}")->assertRedirect('/admin/events');
        $this->assertModelMissing($event);
        $this->assertFileDoesNotExist("{$this->folder}/{$new}");
    }

    public function test_cartel_vertical_para_celular(): void
    {
        $event = $this->createEvent(['image' => $this->png(), 'image_mobile' => $this->png(), 'is_public' => '1']);
        [$image, $mobile] = [$event->image, $event->image_mobile];
        $this->assertNotSame($image, $mobile);
        $this->get('/')->assertInertia(fn (Page $p) => $p->where('events.0.image_mobile_url', $event->imageUrl('image_mobile', 'public-events.image')));
        foreach (['image', 'image_mobile'] as $field) {
            foreach (['admin.events.image', 'public-events.image'] as $route) {
                $response = $this->get($event->imageUrl($field, $route))->assertOk();
                $this->assertSame($event->{$field}, $response->baseResponse->getFile()->getFilename());
            }
        }

        // Cambiar uno no toca el otro.
        $this->post("/admin/events/{$event->id}", ['_method' => 'put', 'name' => 'Otro', 'starts_at' => '2027-02-01T09:00', 'image_mobile' => $this->png()])->assertSessionHasNoErrors();
        $this->assertSame($image, $event->refresh()->image);
        $this->assertFileDoesNotExist("{$this->folder}/{$mobile}");
        $this->assertFileExists("{$this->folder}/{$image}");

        $this->delete("/admin/events/{$event->id}");
        $this->assertSame([], glob("{$this->folder}/*"));
    }

    public function test_solo_acepta_imagenes_y_fechas_validas(): void
    {
        $this->post('/admin/events', [
            'name' => '', 'starts_at' => '2027-02-01T09:00', 'ends_at' => '2027-01-01T09:00',
            'image' => UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;'),
        ])->assertSessionHasErrors(['name', 'ends_at', 'image']);
        $this->assertSame(0, Event::count());
    }

    public function test_capacidad_opcional(): void
    {
        $event = $this->createEvent(['capacity' => 40]);
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p->where('event.capacity', 40));
        $this->get('/admin/events')->assertInertia(fn (Page $p) => $p->where('events.data.0.capacity', 40));

        $data = ['name' => 'Congreso', 'starts_at' => '2027-02-01T09:00'];
        $this->put("/admin/events/{$event->id}", [...$data, 'capacity' => 0])->assertSessionHasErrors('capacity');
        $this->put("/admin/events/{$event->id}", [...$data, 'capacity' => ''])->assertSessionHasNoErrors();
        $this->assertNull($event->refresh()->capacity);
    }

    public function test_checklist(): void
    {
        $event = $this->createEvent();
        $other = $this->createEvent();
        $this->post("/admin/events/{$event->id}/tasks", ['name' => 'Salón'])->assertSessionHasNoErrors();
        $task = $event->tasks()->firstOrFail();

        $this->put("/admin/events/{$other->id}/tasks/{$task->id}", ['status' => 'done'])->assertNotFound();
        $this->assertSame('pending', $task->status);
        $this->put("/admin/events/{$event->id}/tasks/{$task->id}", ['status' => 'otro'])->assertSessionHasErrors('status');
        $this->put("/admin/events/{$event->id}/tasks/{$task->id}", ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->get('/admin/events')->assertInertia(fn (Page $p) => $p->where('events.data.1.done_count', 0)->where('events.data.1.tasks_count', 1));
        $this->put("/admin/events/{$event->id}/tasks/{$task->id}", ['status' => 'done'])->assertSessionHasNoErrors();
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p->where('tasks.0.status', 'done')->has('taskStatuses', 3));
        $this->get('/admin/events')->assertInertia(fn (Page $p) => $p->where('events.data.1.done_count', 1)->where('events.data.0.tasks_count', 0));

        $this->delete("/admin/events/{$event->id}/tasks/{$task->id}");
        $this->assertModelMissing($task);
    }

    public function test_partners_con_logo_y_enlace(): void
    {
        $event = $this->createEvent(['is_public' => '1']);
        $other = $this->createEvent(['is_public' => '1']);
        $url = "/admin/events/{$event->id}/partners";

        $this->post($url, ['name' => ''])->assertSessionHasErrors(['name', 'logo']);
        $this->post($url, ['name' => 'X', 'url' => 'javascript:alert(1)', 'logo' => $this->png()])->assertSessionHasErrors('url');
        $this->post($url, ['name' => 'X', 'logo' => UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;')])->assertSessionHasErrors('logo');
        $this->assertSame(0, $event->partners()->count());

        // Sin https:// se completa.
        $this->post($url, ['name' => 'Acme', 'url' => 'acme.com', 'logo' => $this->png()])->assertSessionHasNoErrors();
        $partner = $event->partners()->firstOrFail();
        $old = $partner->logo;
        $this->assertSame('https://acme.com', $partner->url);
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p->where('partners.0.logo_url', $partner->logoUrl()));
        $this->get("/eventos/{$event->id}")->assertInertia(fn (Page $p) => $p->where('partners.0.url', 'https://acme.com')->where('partners.0.logo_url', $partner->logoUrl('public-events.partner-logo')));
        $this->get($partner->logoUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($partner->logoUrl('public-events.partner-logo'))->assertOk();
        $this->get("/eventos/{$other->id}/partners/{$partner->id}/logo")->assertNotFound();
        $this->delete("/admin/events/{$other->id}/partners/{$partner->id}")->assertNotFound();

        // Sin elegir otro logo se conserva; al cambiarlo se borra el anterior.
        $this->post("{$url}/{$partner->id}", ['_method' => 'put', 'name' => 'Acme 2', 'url' => ''])->assertSessionHasNoErrors();
        $this->assertSame([$old, null], [$partner->refresh()->logo, $partner->url]);
        $this->post("{$url}/{$partner->id}", ['_method' => 'put', 'name' => 'Acme 2', 'logo' => $this->png()])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist("{$this->folder}/{$old}");

        $event->update(['is_public' => false]);
        $this->get($partner->refresh()->logoUrl('public-events.partner-logo'))->assertNotFound();

        $this->delete("{$url}/{$partner->id}")->assertSessionHasNoErrors();
        $this->assertSame([], glob("{$this->folder}/*"));

        // Al eliminar el evento también se borran los logos.
        $this->post($url, ['name' => 'Acme', 'logo' => $this->png()])->assertSessionHasNoErrors();
        $this->delete("/admin/events/{$event->id}");
        $this->assertSame([], glob("{$this->folder}/*"));
    }

    public function test_asistentes_y_seguimiento(): void
    {
        $event = $this->createEvent();
        $url = "/admin/events/{$event->id}/attendees";
        $data = ['name' => 'Ana', 'phone' => '6181234567', 'status' => 'interested', 'amount' => 500, 'follow_up_on' => '2027-01-10', 'notes' => 'Llamar'];

        $this->post($url, [...$data, 'phone' => ''])->assertSessionHasErrors('phone');
        $this->post($url, [...$data, 'status' => 'otro'])->assertSessionHasErrors('status');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $attendee = EventAttendee::firstOrFail();

        $this->patch("{$url}/{$attendee->id}/status", ['status' => 'paid'])->assertSessionHasErrors('payment_method');
        $this->put("{$url}/{$attendee->id}", [...$data, 'status' => 'paid', 'payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->get("/admin/events/{$event->id}")->assertInertia(fn (Page $p) => $p
            ->where('attendees.0.status', 'paid')
            ->where('attendees.0.notes', 'Llamar')
            ->where('attendees.0.follow_up_on', '2027-01-10'));

        $this->put("{$url}/{$attendee->id}", [...$data, 'name' => 'Ana López'])->assertSessionHasNoErrors();
        $this->assertSame('Ana López', $attendee->refresh()->name);

        $this->delete("/admin/events/{$event->id}");
        $this->assertModelExists($event);
        $this->delete("{$url}/{$attendee->id}");
        $this->assertModelMissing($attendee);
    }

    public function test_los_eventos_son_internos_y_piden_permiso(): void
    {
        $event = $this->createEvent(['image' => $this->png()]);

        $this->actingAs($this->encargado);
        $this->get('/admin/events')->assertForbidden();
        $this->get("/admin/events/{$event->id}/image")->assertForbidden();

        $this->encargado->givePermissionTo('events.view');
        $this->get("/admin/events/{$event->id}")->assertOk();
        $this->post("/admin/events/{$event->id}/tasks", ['name' => 'X'])->assertForbidden();
        $this->post("/admin/events/{$event->id}/attendees", [])->assertForbidden();
        $this->post("/admin/events/{$event->id}/partners", [])->assertForbidden();

        auth()->logout();
        $this->get("/admin/events/{$event->id}")->assertRedirect('/login');
        $this->get("/admin/events/{$event->id}/image")->assertRedirect('/login');
    }

    public function test_el_menu_tiene_eventos_antes_de_administracion(): void
    {
        $this->assertSame(['Eventos', 'Administración'], Menu::query()->orderBy('order')->pluck('name')->slice(-2)->values()->all());
        $this->assertSame(0, Link::query()->whereNull('permission_id')->count());
    }
}
