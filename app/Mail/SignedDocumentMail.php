<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The copy of a signed document for who signed it, with the PDF attached. */
class SignedDocumentMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        public string $documents,
        public string $signedOn,
        private string $pdf,
        private string $filename,
        // Who signs the email ("Grazie, Davide"): the first name of the physiotherapist.
        public string $signature = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Copia dei documenti firmati'.($this->studio ? ' - '.$this->studio : ''));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.signed-document');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf')];
    }
}
