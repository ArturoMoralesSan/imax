<?php

namespace App\Mail;

use App\Models\EventAttendee;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EventConfirmedMail extends Mailable
{
    public function __construct(public EventAttendee $attendee) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Registro confirmado: {$this->attendee->event->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.evento_confirmado', with: [
            'event' => $this->attendee->event,
            // Quien se capturó en el panel no tiene página de registro.
            'url' => $this->attendee->token ? route('public-events.result', $this->attendee->token) : null,
        ]);
    }
}
