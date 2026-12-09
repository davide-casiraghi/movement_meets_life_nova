<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A treatment of the Diario trattamenti sent to the patient, with the PDF attached. */
class TreatmentNoteMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $date,
        private string $pdf,
        private string $filename,
        // Who signs the email: the first name of the physiotherapist, or the practice.
        public string $signature = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Il tuo trattamento del '.$this->date);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.treatment-note');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf')];
    }
}
