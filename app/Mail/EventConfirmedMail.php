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
        return new Envelope(subject: "Tu lugar está confirmado: {$this->attendee->event->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.evento_confirmado', with: [
            'event' => $this->attendee->event,
            // El cartel solo se entrega mientras el evento esté publicado.
            'poster' => $this->attendee->event->is_public && $this->attendee->event->image ? url($this->attendee->event->imageUrl('image', 'public-events.image')) : null,
            'qr' => $this->attendee->qrPng(),
            'url' => $this->attendee->token ? route('public-events.result', $this->attendee->token) : null,
        ]);
    }
}
