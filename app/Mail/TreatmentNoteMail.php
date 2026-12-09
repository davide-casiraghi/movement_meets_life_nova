<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A treatment of the Diario trattamenti sent to the patient: the text written in "Invia al paziente". */
class TreatmentNoteMail extends Mailable
{
    public function __construct(
        public string $customSubject,
        public string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->customSubject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.treatment-note');
    }
}
