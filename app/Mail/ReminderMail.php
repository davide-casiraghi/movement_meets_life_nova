<?php

namespace App\Mail;

use App\Models\Reminder;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The notification of a reminder, to its owner (the user of the panel who wrote it); $url: "Segna come fatto" (signed link). */
class ReminderMail extends Mailable
{
    public function __construct(
        public Reminder $reminder,
        public string $time,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Promemoria: '.$this->reminder->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reminder');
    }
}
