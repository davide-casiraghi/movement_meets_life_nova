<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Enums\ContactPreference;
use App\Mail\TreatmentNoteMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Services\Gestionale\FormDocuments;
use App\Support\Gestionale\Studio;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

/**
 * "Invia info per raggiungermi" (Generali > Contatti): the address of the studio and the
 * "Informazioni per raggiungere lo studio" (Impostazioni > Dati studio > Domicilio), by
 * email or WhatsApp as the "Preferenza di contatto" says. To the patient, or to the
 * legal representative (minors, patients with a representative).
 */
trait SendsStudioDirections
{
    /**
     * The channel for a contact preference: email or WhatsApp as chosen; for "Chiamata",
     * "Tutte" or none, WhatsApp when the mobile is valid, else email.
     */
    public static function directionsChannel(Patient $patient, ?string $preference): string
    {
        return match ($preference) {
            ContactPreference::Email->value => 'email',
            ContactPreference::WhatsApp->value => 'whatsapp',
            default => $patient->reminderContact('whatsapp') !== null ? 'whatsapp' : 'email',
        };
    }

    public static function directionsMessage(string $name): string
    {
        $address = FormDocuments::studioAddress();
        $directions = trim(str_replace("\r\n", "\n", (string) Studio::get('directions')));
        $studio = (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);

        return implode("\n\n", array_filter([
            "Gentile {$name},\necco come raggiungere lo studio.",
            $address !== '' ? $address."\nhttps://www.google.com/maps/search/?api=1&query=".rawurlencode($address) : null,
            $directions,
            'A presto!'.($studio !== '' ? "\n".$studio : ''),
        ]));
    }

    /**
     * By email it is sent here (returns ''); WhatsApp returns the wa.me address with the text
     * ready (sent from WhatsApp by the physiotherapist). Null when it was not sent.
     */
    public function sendStudioDirections(string $channel): ?string
    {
        $patient = $this->getRecord();
        abort_unless(auth()->user()->can('view', $patient), 403);

        $to = in_array($channel, ['email', 'whatsapp'], true) ? $patient->reminderContact($channel) : null;
        $who = $patient->remindsRepresentative() ? 'Il rappresentante legale' : 'Il paziente';

        $problem = match (true) {
            blank(Studio::get('directions')) => 'Scrivi prima le informazioni in Impostazioni › Dati studio › Domicilio',
            ! in_array($channel, ['email', 'whatsapp'], true) => 'Scegli email o WhatsApp',
            $channel === 'email' && $to === null => $who.' non ha un indirizzo email',
            $channel === 'whatsapp' && $to === null => $who.' non ha un cellulare valido',
            default => null,
        };

        if ($problem) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        $message = self::directionsMessage((string) $to['name']);

        if ($channel === 'whatsapp') {
            AccessLog::record('directions_sent', $patient, ['channel' => 'whatsapp']);

            return 'https://wa.me/'.$to['whatsapp'].'?text='.rawurlencode($message);
        }

        try {
            Mail::to($to['email'])->send(new TreatmentNoteMail('Come raggiungere lo studio', $message));
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

            return null;
        }

        AccessLog::record('directions_sent', $patient, ['channel' => 'email']);
        Notification::make()->title('Informazioni inviate per email a '.$to['email'])->success()->send();

        return '';
    }
}
