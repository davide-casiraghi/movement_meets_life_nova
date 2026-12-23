<?php

namespace App\Mail;

use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * An invoice sent to the patient ("Invia fattura" of Contabilità), with the PDF attached. Sent
 * right away (not queued), so the PDF never sits in the jobs table.
 */
class InvoiceMail extends Mailable
{
    public function __construct(
        public string $title,
        public string $number,
        public string $customerName,
        public string $practitioner,
        private string $pdf,
        private string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->title} {$this->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invoice');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf')];
    }
}
