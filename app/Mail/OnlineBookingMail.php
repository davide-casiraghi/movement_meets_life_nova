<?php

namespace App\Mail;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\Appointment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Notification of a booking made on the website. Who, when, what and how to
 * contact them: never the health data (they stay in the gestionale).
 */
class OnlineBookingMail extends Mailable
{
    public function __construct(
        public Appointment $appointment,
        public ?string $contactPreference,
    ) {}

    public function envelope(): Envelope
    {
        $start = $this->appointment->starts_at->copy()->setTimezone(config('gestionale.timezone'));

        return new Envelope(subject: 'Nuova prenotazione online: '.$this->appointment->patient?->full_name.' - '.$start->format('d/m/Y H:i'));
    }

    public function content(): Content
    {
        $tz = config('gestionale.timezone');
        $start = $this->appointment->starts_at->copy()->setTimezone($tz)->locale('it');
        $end = $this->appointment->ends_at->copy()->setTimezone($tz);

        return new Content(markdown: 'mail.online-booking', with: [
            'patient' => $this->appointment->patient,
            'when' => ucfirst($start->translatedFormat('l j F Y')).', '.$start->format('H:i').' - '.$end->format('H:i'),
            'service' => $this->appointment->service?->name ?? $this->appointment->title,
            'url' => PatientResource::getUrl('view', ['record' => $this->appointment->patient_id, 'tab' => 'valutazioni'], panel: 'gestionale'),
        ]);
    }
}
