<?php

namespace App\Services\Gestionale;

use App\Mail\TreatmentNoteMail;
use App\Models\AccessLog;
use App\Models\TreatmentNote;
use App\Support\Gestionale\Studio;
use App\Support\TemplateHtml;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * "Invia esercizi al paziente" of the Diario trattamenti: the "Esercizi per casa" as a text message, proposed by
 * defaultMessage() and changed by the physiotherapist before sending. By email it is sent right
 * away; on WhatsApp the chat opens with the text ready (sent from WhatsApp). Every sending goes
 * to the access log.
 */
class TreatmentNoteSender
{
    /** wa.me links much longer than this are not opened by every browser and phone. */
    public const WHATSAPP_MAX = 4000;

    public const EMAIL_MAX = 20000;

    public const SUBJECT_MAX = 150;

    public static function defaultSubject(TreatmentNote $note): string
    {
        return 'I tuoi esercizi per casa del '.self::date($note);
    }

    public static function defaultMessage(TreatmentNote $note): string
    {
        $sender = Studio::senderName();

        // Only the "Esercizi per casa" of the treatment.
        return 'Ciao '.trim((string) $note->patient->first_name).",\n\n"
            .'ecco gli esercizi da fare a casa dopo il trattamento del '.self::date($note).":\n\n"
            .self::exercises($note)."\n\n"
            .'A presto'.($sender !== '' ? ",\n{$sender}" : '!');
    }

    /** Why it cannot be sent by this channel with this message and subject, or null. */
    public static function problem(TreatmentNote $note, string $channel, string $message, ?string $subject = null): ?string
    {
        $patient = $note->patient;

        return match (true) {
            ! in_array($channel, ['email', 'whatsapp'], true) => 'Canale non valido',
            self::exercises($note) === '' => 'Questo trattamento non ha esercizi per casa',
            $channel === 'email' && blank($patient->email) => 'Il paziente non ha un indirizzo email',
            $channel === 'whatsapp' && $patient->whatsappNumber() === null => 'Il paziente non ha un cellulare valido',
            trim($message) === '' => 'Scrivi il messaggio',
            $channel === 'whatsapp' && mb_strlen($message) > self::WHATSAPP_MAX => 'Il messaggio è troppo lungo per WhatsApp (al massimo '.self::WHATSAPP_MAX.' caratteri): accorcialo o invialo per email',
            $channel === 'email' && mb_strlen($message) > self::EMAIL_MAX => 'Il messaggio può avere al massimo '.self::EMAIL_MAX.' caratteri',
            $channel === 'email' && trim((string) $subject) === '' => 'Scrivi l’oggetto dell’email',
            $channel === 'email' && mb_strlen((string) $subject) > self::SUBJECT_MAX => 'L’oggetto può avere al massimo '.self::SUBJECT_MAX.' caratteri',
            default => null,
        };
    }

    /** Sends it by email, or returns the wa.me address with the message ready (null for email). */
    public static function send(TreatmentNote $note, string $channel, string $message, ?string $subject = null): ?string
    {
        $message = trim(str_replace("\r\n", "\n", $message));
        if ($problem = self::problem($note, $channel, $message, $subject)) {
            throw new InvalidArgumentException($problem);
        }

        if ($channel === 'email') {
            Mail::to($note->patient->email)->send(new TreatmentNoteMail(trim((string) $subject), $message));
        }
        AccessLog::record('treatment_note_sent', $note, ['channel' => $channel]);

        return $channel === 'whatsapp'
            ? 'https://wa.me/'.$note->patient->whatsappNumber().'?text='.rawurlencode($message)
            : null;
    }

    /** The "Esercizi per casa" of the treatment as text ('' when there are none). */
    public static function exercises(TreatmentNote $note): string
    {
        return self::plainText($note->fieldHtml('home_exercises'));
    }

    /** The HTML of the editor as text: paragraphs and lines kept, list items with a bullet. */
    public static function plainText(?string $html): string
    {
        $html = TemplateHtml::sanitize($html);
        $html = preg_replace('/<li\b[^>]*>/i', '• ', $html);
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#</(p|div|h[1-4]|li|tr|blockquote)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text);
        $text = preg_replace("/ *\n */", "\n", $text);

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private static function date(TreatmentNote $note): string
    {
        return $note->treated_on->format('d/m/Y');
    }
}
