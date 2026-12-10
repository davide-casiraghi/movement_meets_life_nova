<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Services\Gestionale\PatientDataRequests;
use Filament\Notifications\Notification;

/**
 * "Chiedi dati al paziente" (Generali of the patient page, next to "Aggiorna dati paziente"):
 * a message with a link to a form where the patient fills in the data for the invoices.
 */
trait RequestsPatientData
{
    /** The message and the email subject proposed, to be changed before sending. */
    public function patientDataMessage(): array
    {
        abort_unless($this->canEditPatient(), 403);

        return ['message' => PatientDataRequests::defaultMessage($this->getRecord()), 'subject' => PatientDataRequests::defaultSubject()];
    }

    /** By email it is sent here (returns ''); WhatsApp returns the wa.me address with the text ready. Null when not sent. */
    public function sendPatientDataRequest(string $channel, string $message, ?string $subject = null): ?string
    {
        abort_unless($this->canEditPatient(), 403);
        $patient = $this->getRecord();

        if ($problem = PatientDataRequests::problem($patient, $channel, $message, $subject)) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        try {
            $url = PatientDataRequests::send($patient, $channel, $message, $subject);
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

            return null;
        }

        if ($channel === 'email') {
            Notification::make()->title('Richiesta inviata per email a '.$patient->email)->success()->send();
        }

        return $url ?? '';
    }
}
