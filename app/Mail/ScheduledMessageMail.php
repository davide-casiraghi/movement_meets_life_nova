<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A scheduled message to a patient (Reminders › Scheduled messages), sent at its time. */
class ScheduledMessageMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        public string $body,
        public ?string $customSubject = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: filled($this->customSubject) ? $this->customSubject : 'Messaggio'.($this->studio ? ' da '.$this->studio : ''));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.scheduled-message');
    }
}
