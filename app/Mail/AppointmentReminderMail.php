<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Automatic reminder of an appointment (gestionale:send-appointment-reminders). Only date, time and
 * address, never what the therapy is for: notifications show on a locked screen. Date and time are
 * in the subject, to be read without opening it; the answer goes to the email of the studio.
 */
class AppointmentReminderMail extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $studio,
        /** e.g. "domani, venerdì 12 dicembre, alle 10:15" */
        public string $when,
        /** Of the appointment (home visit), else of the studio; '' when unknown. */
        public string $address,
        public CarbonInterface $start,
        public string $replyToEmail = '',
        /** "Disattiva i promemoria" (StopRemindersController). */
        public string $stopUrl = '',
        /** To a legal representative (minor, or patient with a representative): the first name of the patient; else ''. */
        public string $patientName = '',
    ) {}

    public function envelope(): Envelope
    {
        $start = $this->start->copy()->locale('it');

        return new Envelope(
            subject: 'Promemoria appuntamento'.($this->patientName !== '' ? ' di '.$this->patientName : '').': '.$start->translatedFormat('l j F').' alle '.$start->format('H:i'),
            replyTo: filter_var($this->replyToEmail, FILTER_VALIDATE_EMAIL) ? [new Address($this->replyToEmail, $this->studio ?: null)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-reminder');
    }
}
