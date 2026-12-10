<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Chiedi i dati al paziente": the message written by the physiotherapist and the button to the form. */
class PatientDataRequestMail extends Mailable
{
    public function __construct(
        public string $customSubject,
        public string $body,
        public string $url,
        public int $days,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->customSubject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.patient-data-request');
    }
}
