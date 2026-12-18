<?php

namespace App\Mail;

use App\Models\DeleteHistory;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

class DeletionRequestedMail extends Mailable
{
    public function __construct(public DeleteHistory $delete) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Solicitud para eliminar un registro');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.solicitud_eliminar', with: [
            // Enlace firmado: solo funciona el que llega por correo.
            'url' => URL::signedRoute('deletions.review', ['deletion' => $this->delete->id]),
        ]);
    }
}
