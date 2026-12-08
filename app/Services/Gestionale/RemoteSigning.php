<?php

namespace App\Services\Gestionale;

use App\Mail\SignatureRequestMail;
use App\Mail\SignedDocumentMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\PatientRepresentative;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Support\Gestionale\Studio;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * "Firma a distanza": the forms are sent to who signs through a personal link (by email, or a
 * WhatsApp message written by the physiotherapist), and are signed on the public page
 * (App\Http\Controllers\SignatureController). Also the copy of a signed document, by email.
 */
class RemoteSigning
{
    /** Who signs: the patient or one of their legal representatives (null if not found). */
    public static function signer(Patient $patient, string $signer): Patient|PatientRepresentative|null
    {
        if ($signer === 'patient') {
            return $patient;
        }

        return str_starts_with($signer, 'rep:') ? $patient->representatives()->find((int) substr($signer, 4)) : null;
    }

    /** Where the link goes: the email address or the WhatsApp number of who signs. */
    public static function recipient(Patient $patient, string $signer, string $channel): ?string
    {
        $person = self::signer($patient, $signer);

        return match ($channel) {
            'email' => filled($person?->email) ? (string) $person->email : null,
            'whatsapp' => $person ? Patient::whatsappNumberOf($person->mobile) : null,
            default => null,
        };
    }

    /** Why the documents cannot be sent, or null. */
    public static function problem(Patient $patient, array $forms, string $signer, string $channel): ?string
    {
        return match (true) {
            $forms === [] => 'Scegli almeno un documento',
            ! array_key_exists($channel, SignatureRequest::CHANNELS) => 'Canale non valido',
            self::signer($patient, $signer) === null => 'Firmatario non trovato',
            $patient->birth_date === null => 'Inserisci la data di nascita del paziente: serve per aprire il link',
            $channel === 'email' && self::recipient($patient, $signer, 'email') === null => 'Chi firma non ha un indirizzo email',
            $channel === 'whatsapp' && self::recipient($patient, $signer, 'whatsapp') === null => 'Chi firma non ha un cellulare valido',
            default => null,
        };
    }

    /**
     * Creates the link and sends it: by email right away; for WhatsApp returns the wa.me URL with
     * the message ready (sent from WhatsApp by the physiotherapist).
     *
     * @param  array<int, string>  $formKeys
     */
    public static function send(Patient $patient, array $formKeys, string $signer, string $channel): ?string
    {
        $ready = FormDocuments::readyForms();
        $forms = collect($formKeys)->filter(fn ($key) => is_string($key) && isset($ready[$key]))->unique()->values();

        if ($problem = self::problem($patient, $forms->all(), $signer, $channel)) {
            throw new InvalidArgumentException($problem);
        }

        $recipient = (string) self::recipient($patient, $signer, $channel);
        [$request, $token] = SignatureRequest::issue(
            $patient,
            $forms->map(fn (string $key) => ['key' => $key, 'name' => $ready[$key]])->all(),
            $signer,
            $channel,
            $recipient,
        );
        $url = $request->url($token);
        $firstName = trim((string) self::signer($patient, $signer)->first_name);

        AccessLog::record('signature_requested', $patient, ['forms' => $forms->map(fn ($key) => $ready[$key])->all(), 'channel' => $channel]);

        if ($channel === 'email') {
            Mail::to($recipient)->send(new SignatureRequestMail($firstName, self::studioName(), $request->title(), $url, SignatureRequest::DAYS));

            return null;
        }

        $studio = self::studioName();
        $text = 'Ciao '.$firstName.",\n\n"
            .($studio ?: 'lo studio').' ti chiede di leggere e firmare questi documenti: '.$request->title().".\n\n"
            .'Leggi e firma qui: '.$url."\n"
            .'Il link vale '.SignatureRequest::DAYS.' giorni e ti verrà chiesta la data di nascita del paziente.';

        return 'https://wa.me/'.$recipient.'?text='.rawurlencode($text);
    }

    /** The email address of who signed a document (null if none). */
    public static function signerEmail(SignedDocument $document): ?string
    {
        $person = $document->patient ? self::signer($document->patient, $document->signer) : null;

        return filled($person?->email) ? (string) $person->email : null;
    }

    /** Sends the signed PDF by email to $email (who signed it, by default). */
    public static function sendCopy(SignedDocument $document, ?string $email = null): void
    {
        $email = trim((string) ($email ?? self::signerEmail($document)));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Indirizzo email non valido');
        }

        $person = self::signer($document->patient, $document->signer);
        $signedOn = $document->signed_at->copy()->setTimezone(config('gestionale.timezone'))->format('d/m/Y');
        $filename = Str::slug('documenti firmati '.$signedOn).'.pdf';

        Mail::to($email)->send(new SignedDocumentMail(
            trim((string) $person?->first_name),
            self::studioName(),
            $document->title(),
            $signedOn,
            $document->pdf(),
            $filename,
            self::signatureName(),
        ));

        AccessLog::record('signed_document_sent', $document, ['channel' => 'email']);
    }

    /** Who signs the emails to the patients: the first name of the physiotherapist (Impostazioni > Dati studio), or the company. */
    private static function signatureName(): string
    {
        return trim((string) (Studio::isCompany() ? Studio::get('company_name') : Studio::get('first_name')));
    }

    private static function studioName(): string
    {
        return (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
    }
}
