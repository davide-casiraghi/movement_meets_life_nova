<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Firma a distanza" by email: the link to read and sign the documents (valid
 * SignatureRequest::DAYS days). No health data: only the names of the documents.
 */
class SignatureRequestMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        public string $documents,
        public string $url,
        public int $days,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Documenti da firmare'.($this->studio ? ' - '.$this->studio : ''));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.signature-request');
    }
}
