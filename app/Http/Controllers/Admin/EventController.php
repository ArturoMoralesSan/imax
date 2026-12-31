<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventPartner;
use App\Models\EventPhase;
use App\Models\EventTask;
use App\Services\EventConfirmation;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EventController extends Controller
{
    public function index(): Response
    {
        EventAttendee::releaseExpired();

        return Inertia::render('admin/events/Index', [
            'events' => Event::query()
                ->withCount([
                    'tasks',
                    'tasks as done_count' => fn ($q) => $q->where('status', 'done'),
                    ...collect(EventAttendee::STATUSES)->mapWithKeys(fn ($label, $status) => [
                        "attendees as {$status}_count" => fn ($q) => $q->where('status', $status),
                    ]),
                ])
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->through(fn (Event $e) => [
                    ...$e->only(['id', 'name', 'location', 'capacity', 'tasks_count', 'done_count', 'paid_count', 'pending_count', 'interested_count']),
                    'starts_at' => $e->starts_at->format('d/m/Y h:i A'),
                    'image_url' => $e->imageUrl(),
                ]),
        ]);
    }

    public function show(Event $event, EventConfirmation $confirmation): Response
    {
        EventAttendee::releaseExpired();

        return Inertia::render('admin/events/Show', [
            'event' => [
                ...$event->only(['id', 'name', 'description', 'location', 'price', 'capacity']),
                'starts_at' => $event->starts_at->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, hh:mm A'),
                'ends_at' => $event->ends_at?->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, hh:mm A'),
                'image_url' => $event->imageUrl(),
                'image_mobile_url' => $event->imageUrl('image_mobile'),
                'current_price' => $event->currentPrice(),
                'ended' => $event->hasEnded(),
                'public_url' => $event->is_public ? route('public-events.show', $event) : null,
                'phases' => $event->phases->map(fn (EventPhase $p) => [
                    ...$p->only(['id', 'name', 'price']),
                    'starts_at' => $p->starts_at->format('d/m/Y h:i A'),
                    'ends_at' => $p->ends_at?->format('d/m/Y h:i A'),
                    'current' => $p->is($event->currentPhase()),
                ]),
            ],
            'tasks' => $event->tasks->map->only(['id', 'name', 'status']),
            'partners' => $event->partners->map(fn (EventPartner $p) => [
                ...$p->only(['id', 'name', 'url']),
                'logo_url' => $p->logoUrl(),
            ]),
            'attendees' => $event->attendees->map(fn (EventAttendee $a) => [
                ...$a->only(['id', 'folio', 'name', 'phone', 'email', 'profile', 'status', 'amount', 'payment_method', 'phase', 'notes']),
                'follow_up_on' => $a->follow_up_on?->format('Y-m-d'),
                'emailed_at' => $a->emailed_at?->format('d/m/Y h:i A'),
                // La misma página que recibe quien compra, con su folio y su QR.
                'ticket_url' => $a->status === 'paid' && $a->token ? route('public-events.result', $a->token, false) : null,
                'checked_in_at' => $a->checked_in_at?->format('d/m/Y h:i A'),
                'whatsapp_url' => $a->status === 'paid' ? $confirmation->whatsappUrl($a->setRelation('event', $event)) : null,
            ]),
            'taskStatuses' => EventTask::STATUSES,
            'statuses' => EventAttendee::STATUSES,
            'methods' => EventAttendee::METHODS,
            'profiles' => EventAttendee::PROFILES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/events/Form', ['event' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = $this->save($request, new Event);
        Toast::success('Se ha agregado un evento.');

        return to_route('admin.events.show', $event);
    }

    public function edit(Event $event): Response
    {
        return Inertia::render('admin/events/Form', [
            'event' => [
                ...$event->only(['id', 'name', 'description', 'location', 'price', 'capacity', 'is_public']),
                'phases' => $event->phases->map(fn (EventPhase $p) => [
                    ...$p->only(['name', 'price']),
                    'starts_at' => $p->starts_at->format('Y-m-d\TH:i'),
                    'ends_at' => $p->ends_at?->format('Y-m-d\TH:i') ?? '',
                ]),
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
                'image_url' => $event->imageUrl(),
                'image_mobile_url' => $event->imageUrl('image_mobile'),
            ],
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->save($request, $event);
        Toast::success('Se ha actualizado un evento.');

        return to_route('admin.events.show', $event);
    }

    public function destroy(Event $event): RedirectResponse
    {
        // Los datos de contacto no se pierden por un clic: primero hay que quitar a los asistentes.
        if ($event->attendees()->exists()) {
            Toast::error('No se puede eliminar un evento con asistentes registrados.');

            return back();
        }

        $logos = $event->partners->pluck('logo')->all();
        $event->delete();
        array_map($this->deleteImage(...), $logos);
        $this->deleteImage($event->image);
        $this->deleteImage($event->image_mobile);
        Toast::success('Evento eliminado.');

        return to_route('admin.events.index');
    }

    public function image(Request $request, Event $event): BinaryFileResponse
    {
        $file = $event->imageFile($request->query('field') === 'image_mobile' ? 'image_mobile' : 'image');
        abort_unless($file, 404);

        return response()->file($file);
    }

    private function save(Request $request, Event $event): Event
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'price' => ['nullable', 'numeric', 'between:0,1000000'],
            'capacity' => ['nullable', 'integer', 'between:1,100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_mobile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_public' => ['nullable', 'boolean'],
            'phases' => ['nullable', 'array', 'max:20'],
            'phases.*.name' => ['required', 'string', 'max:255'],
            'phases.*.price' => ['required', 'numeric', 'between:0,1000000'],
            'phases.*.starts_at' => ['required', 'date'],
            'phases.*.ends_at' => ['nullable', 'date', 'after:phases.*.starts_at'],
        ], [], [
            'name' => 'nombre',
            'description' => 'descripción',
            'location' => 'lugar',
            'starts_at' => 'inicio',
            'ends_at' => 'finalización',
            'price' => 'precio',
            'capacity' => 'capacidad',
            'image' => 'imagen',
            'image_mobile' => 'cartel vertical',
            'phases.*.name' => 'nombre',
            'phases.*.price' => 'precio',
            'phases.*.starts_at' => 'inicio',
            'phases.*.ends_at' => 'fin',
        ]);

        $data['price'] ??= 0;
        $data['is_public'] = $request->boolean('is_public');
        $phases = $data['phases'] ?? [];
        unset($data['image'], $data['image_mobile'], $data['phases']);
        $previous = [];

        foreach (['image', 'image_mobile'] as $field) {
            if (! $request->hasFile($field)) {
                continue;
            }

            // move() y no store(): store() falla cuando el servidor no da la ruta real del archivo temporal.
            $file = $request->file($field);
            $data[$field] = Str::random(40).'.'.$file->extension();
            $file->move(config('imax.events_path'), $data[$field]);
            $previous[] = $event->{$field};
        }

        DB::transaction(function () use ($event, $data, $phases) {
            $event->fill($data)->save();
            // El asistente guarda el nombre del momento de venta, así que se pueden rehacer.
            $event->phases()->delete();
            $event->phases()->createMany($phases);
        });
        array_map($this->deleteImage(...), $previous);

        return $event;
    }

    private function deleteImage(?string $name): void
    {
        if ($name) {
            File::delete($this->imagePath($name));
        }
    }

    private function imagePath(string $name): string
    {
        return config('imax.events_path').DIRECTORY_SEPARATOR.$name;
    }
}
