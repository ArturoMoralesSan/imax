<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Support\Toast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Entrada al evento: lee el QR (o el folio) y lo quema.
 */
class EventCheckInController extends Controller
{
    public function show(Event $event): Response
    {
        return Inertia::render('admin/events/Scanner', [
            'event' => [...$event->only(['id', 'name']), 'starts_at' => $event->longDate()],
            'counts' => $this->counts($event),
            'statuses' => EventAttendee::STATUSES,
        ]);
    }

    public function store(Request $request, Event $event): JsonResponse
    {
        $code = trim($request->validate(['code' => ['required', 'string', 'max:500']], [], ['code' => 'código'])['code']);

        // El QR trae la dirección de la compra, que termina en el token; a mano se escribe el folio.
        $attendee = preg_match('/[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}/i', $code, $match)
            ? EventAttendee::query()->where('token', strtolower($match[0]))->first()
            : EventAttendee::query()->where('folio', $code)->first();

        $result = match (true) {
            ! $attendee => 'unknown',
            $attendee->event_id !== $event->id => 'other_event',
            $attendee->status !== 'paid' => 'unpaid',
            // En una sola instrucción: si dos teléfonos leen el mismo QR, solo uno lo quema.
            EventAttendee::query()->whereKey($attendee->id)->where('status', 'paid')->whereNull('checked_in_at')->update(['checked_in_at' => now()]) === 1 => 'ok',
            default => 'used',
        };

        return response()->json([
            'result' => $result,
            'attendee' => $attendee ? [
                ...$attendee->refresh()->only(['name', 'folio', 'phase']),
                'profile' => EventAttendee::PROFILES[$attendee->profile] ?? null,
                'event' => $attendee->event->name,
                'checked_in_at' => $attendee->checked_in_at?->format('d/m/Y h:i A'),
            ] : null,
            'counts' => $this->counts($event),
        ]);
    }

    /**
     * Para quien no trae su QR: busca por correo, nombre, teléfono o folio y dice si ya pagó.
     * Va por POST para no dejar correos en la dirección ni en los registros del servidor.
     */
    public function search(Request $request, Event $event): JsonResponse
    {
        $text = trim($request->validate(['q' => ['required', 'string', 'min:3', 'max:255']], [], ['q' => 'búsqueda'])['q']);
        EventAttendee::releaseExpired();
        $like = '%'.addcslashes($text, '%_\\').'%';
        $phone = preg_replace('/[\s()+-]/', '', $text);

        $found = EventAttendee::query()
            ->where('event_id', $event->id)
            ->where(fn ($q) => $q
                ->where('email', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('folio', 'like', $like)
                // Los teléfonos se guardan como se escribieron, con o sin espacios y guiones.
                ->when(preg_match('/^\d{3,}$/', $phone), fn ($q) => $q->orWhereRaw("REPLACE(REPLACE(phone, ' ', ''), '-', '') LIKE ?", ["%{$phone}%"])))
            ->orderBy('name')->orderBy('id')->limit(20)->get();

        return response()->json(['attendees' => $found->map(fn (EventAttendee $a) => [
            ...$a->only(['id', 'name', 'email', 'phone', 'folio', 'status', 'amount']),
            'checked_in_at' => $a->checked_in_at?->format('d/m/Y h:i A'),
        ])]);
    }

    /**
     * Marca la asistencia desde la lista, por si no se escaneó el QR.
     */
    public function update(Event $event, EventAttendee $attendee): RedirectResponse
    {
        if ($attendee->status !== 'paid') {
            Toast::error('Solo se marca la asistencia de quien ya pagó.');

            return back();
        }

        // Si ya había entrado se conserva su hora.
        EventAttendee::query()->whereKey($attendee->id)->whereNull('checked_in_at')->update(['checked_in_at' => now()]);
        Toast::success("Se marcó la asistencia de {$attendee->name}.");

        return back();
    }

    /**
     * Deshace una entrada marcada por error: el QR vuelve a servir.
     */
    public function destroy(Event $event, EventAttendee $attendee): RedirectResponse
    {
        $attendee->forceFill(['checked_in_at' => null])->save();
        Toast::success("Se quitó la entrada de {$attendee->name}.");

        return back();
    }

    private function counts(Event $event): array
    {
        $paid = EventAttendee::query()->where('event_id', $event->id)->where('status', 'paid');

        return ['entered' => (clone $paid)->whereNotNull('checked_in_at')->count(), 'paid' => $paid->count()];
    }
}
