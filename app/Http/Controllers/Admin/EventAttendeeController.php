<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Services\EventConfirmation;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Asistentes de un evento: pagados, pendientes e interesados.
 */
class EventAttendeeController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->attendees()->create([...$this->validated($request), 'phase' => $event->currentPhase()?->name]);
        Toast::success('Se ha agregado un asistente.');

        return back();
    }

    public function update(Request $request, Event $event, EventAttendee $attendee): RedirectResponse
    {
        // Lo que decide el panel ya no caduca como un pago en línea sin terminar.
        $attendee->fill($this->validated($request, $attendee))->forceFill(['hold_until' => null])->save();
        Toast::success('Se ha actualizado un asistente.');

        return back();
    }

    /**
     * Cambio rápido desde la lista, sin tocar los demás datos.
     */
    public function status(Request $request, Event $event, EventAttendee $attendee): RedirectResponse
    {
        $data = $request->validate(['status' => $this->statusRule()], [], ['status' => 'estado']);

        if ($data['status'] === 'paid' && $attendee->amount > 0 && ! $attendee->payment_method) {
            throw ValidationException::withMessages(['payment_method' => 'Elige la forma de pago.']);
        }

        $attendee->forceFill([...$data, 'hold_until' => null])->save();
        Toast::success('Estado actualizado.');

        return back();
    }

    /**
     * Envía o reenvía el correo de confirmación.
     */
    public function confirm(Event $event, EventAttendee $attendee, EventConfirmation $confirmation): RedirectResponse
    {
        if ($attendee->status !== 'paid') {
            Toast::error('Solo se confirma a quien ya pagó.');
        } elseif ($confirmation->email($attendee)) {
            Toast::success("Confirmación enviada a {$attendee->email}.");
        } else {
            Toast::error('No se pudo enviar el correo. Revisa la dirección del asistente.');
        }

        return back();
    }

    public function destroy(Event $event, EventAttendee $attendee): RedirectResponse
    {
        $attendee->delete();
        Toast::success('Asistente eliminado.');

        return back();
    }

    private function statusRule(): array
    {
        return ['required', Rule::in(array_keys(EventAttendee::STATUSES))];
    }

    private function validated(Request $request, ?EventAttendee $attendee = null): array
    {
        $methods = array_keys(EventAttendee::PANEL_METHODS);

        // Un pago en línea se puede editar sin perder su forma de pago, pero no capturar uno a mano.
        if ($attendee?->payment_method === 'mercado_pago') {
            $methods[] = 'mercado_pago';
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Sin un medio de contacto no se le puede dar seguimiento.
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'profile' => ['nullable', Rule::in(array_keys(EventAttendee::PROFILES))],
            'status' => $this->statusRule(),
            'amount' => ['nullable', 'numeric', 'between:0,1000000'],
            'payment_method' => [
                'nullable',
                Rule::requiredIf($request->input('status') === 'paid' && (float) $request->input('amount') > 0),
                Rule::in($methods),
            ],
            'follow_up_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'payment_method.required' => 'Elige la forma de pago.',
            'phone.required_without' => 'Escribe un teléfono o un correo para darle seguimiento.',
        ], [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'email' => 'correo',
            'profile' => 'perfil',
            'status' => 'estado',
            'amount' => 'monto',
            'payment_method' => 'forma de pago',
            'follow_up_on' => 'próximo contacto',
            'notes' => 'notas',
        ]);
        $data['amount'] ??= 0;

        // La forma de pago solo se captura al cobrar.
        if ($data['status'] !== 'paid') {
            unset($data['payment_method']);
        }

        return $data;
    }
}
