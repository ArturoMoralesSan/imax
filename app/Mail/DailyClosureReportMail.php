<?php

namespace App\Mail;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class DailyClosureReportMail extends Mailable
{
    public function __construct(public Collection $closures, public string $date) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Reporte de cierre - {$this->date}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cierre');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => Pdf::loadView('pdf.daily-closures', ['closures' => $this->closures, 'date' => $this->date])->output(),
                'daily-closures.pdf',
            )->withMime('application/pdf'),
        ];
    }
}
