<?php

namespace App\Mail;

use App\Console\Commands\SendAppointmentReminders;
use App\Models\Appointment;
use App\Support\Gestionale\Studio;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirmation to the patient of a booking made on the website, in the language of the page they
 * booked from (->locale()). Date, time, address, cancellation policy and contacts of the practice:
 * never the treatment nor the health data. The answer goes to the email of the practice.
 */
class OnlineBookingConfirmationMail extends Mailable
{
    public function __construct(
        public Appointment $appointment,
        /** Email of the practice, for the answers; '' when unknown. */
        public string $studioEmail = '',
    ) {}

    public function envelope(): Envelope
    {
        $start = $this->appointment->starts_at->copy()->setTimezone(config('gestionale.timezone'))->locale(app()->getLocale());

        return new Envelope(
            subject: __('booking.mail.subject', [
                'date' => $start->translatedFormat(app()->getLocale() === 'en' ? 'l, F j' : 'l j F'),
                'time' => $start->format('H:i'),
            ]),
            replyTo: filter_var($this->studioEmail, FILTER_VALIDATE_EMAIL) ? [new Address($this->studioEmail)] : [],
        );
    }

    public function content(): Content
    {
        $tz = config('gestionale.timezone');
        $start = $this->appointment->starts_at->copy()->setTimezone($tz)->locale(app()->getLocale());
        $end = $this->appointment->ends_at->copy()->setTimezone($tz);

        return new Content(markdown: 'mail.online-booking-confirmation', with: [
            'name' => self::greetingName((string) $this->appointment->patient?->first_name),
            'when' => $start->translatedFormat(app()->getLocale() === 'en' ? 'l, F j, Y' : 'l j F Y').', '.$start->format('H:i').' - '.$end->format('H:i'),
            'address' => SendAppointmentReminders::address($this->appointment),
            'phone' => (string) (Studio::config()['phone'] ?? ''),
            'sender' => Studio::senderName() ?: (string) Studio::config()['practitioner'],
        ]);
    }

    /**
     * Anyone can type any name and any email in the public form: only a plain name is
     * written in the email ('' otherwise), so that it can't carry links or messages to others.
     */
    private static function greetingName(string $name): string
    {
        $name = trim($name);

        return preg_match("/^[\pL\pM][\pL\pM '’-]{0,39}$/u", $name) ? $name : '';
    }
}
