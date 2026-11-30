<?php

namespace App\Mail;

use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A proforma sent to the patient, with the PDF attached. Sent right away (not
 * queued), so the PDF never sits in the jobs table.
 */
class ProformaMail extends Mailable
{
    public function __construct(
        public string $number,
        public string $customerName,
        public string $practitioner,
        private string $pdf,
        private string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Proforma {$this->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.proforma');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf')];
    }
}
