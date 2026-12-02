<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Invia questionario" by email: only the link (valid QuestionnaireRequest::DAYS days),
 * no health data, not even the name of the questionnaire. Sent right away.
 */
class QuestionnaireMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        public string $url,
        public int $days,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Questionario da compilare'.($this->studio ? ' - '.$this->studio : ''));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.questionnaire');
    }
}
