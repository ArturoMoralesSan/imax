<?php

namespace App\Services;

use App\Mail\EventConfirmedMail;
use App\Models\EventAttendee;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Confirmación de registro a un evento, por correo y por WhatsApp.
 */
class EventConfirmation
{
    /**
     * Si el correo falla, el registro y el pago siguen valiendo: se reenvía desde el panel.
     */
    public function email(EventAttendee $attendee): bool
    {
        if (! $attendee->email) {
            return false;
        }

        try {
            Mail::to($attendee->email)->send(new EventConfirmedMail($attendee));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        $attendee->forceFill(['emailed_at' => now()])->save();

        return true;
    }

    /**
     * Abre WhatsApp con el mensaje escrito para esa persona; null si el celular no sirve.
     */
    public function whatsappUrl(EventAttendee $attendee): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $attendee->phone);

        // Celular de México: 10 dígitos, con o sin 52 (o el 521 de antes).
        if (! preg_match('/^(?:521?)?(\d{10})$/', $digits, $match)) {
            return null;
        }

        return "https://wa.me/52{$match[1]}?text=".rawurlencode($this->message($attendee));
    }

    /**
     * Abre WhatsApp para que la propia persona guarde o comparta su registro.
     */
    public function shareUrl(EventAttendee $attendee): string
    {
        return 'https://wa.me/?text='.rawurlencode($this->message($attendee));
    }

    private function message(EventAttendee $attendee): string
    {
        $event = $attendee->event;

        return implode("\n", array_filter([
            '*Registro confirmado | IMAX Durango*',
            "Nombre: {$attendee->name}",
            "Evento: {$event->name}",
            "Fecha: {$event->longDate()}",
            $event->location ? "Lugar: {$event->location}" : null,
            "Folio: {$attendee->folio()}",
            $attendee->token ? route('public-events.result', $attendee->token) : null,
        ]));
    }
}
