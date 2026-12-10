<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A text written for the patient and sent by email: a treatment of the Diario trattamenti ("Invia al paziente"), the reminder of the appointments. */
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
