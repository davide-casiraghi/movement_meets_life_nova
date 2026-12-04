<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Invia questionario" by email: the message of the physiotherapist ("Anteprima del messaggio"),
 * then the link (valid QuestionnaireRequest::DAYS days); no health data, not even the name of
 * the questionnaire. Sent right away.
 */
class QuestionnaireMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        public string $url,
        public int $days,
        public ?string $body = null,
        public ?string $customSubject = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: filled($this->customSubject) ? $this->customSubject : self::defaultSubject($this->studio));
    }

    /** The subject proposed in "Anteprima del messaggio" (and used when none is written). */
    public static function defaultSubject(string $studio): string
    {
        return 'Questionario da compilare'.($studio ? ' - '.$studio : '');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.questionnaire');
    }
}
