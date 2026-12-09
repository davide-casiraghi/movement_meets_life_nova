<?php

namespace App\Services\Gestionale;

use App\Mail\TreatmentNoteMail;
use App\Models\AccessLog;
use App\Models\TreatmentNote;
use App\Support\Gestionale\Studio;
use App\Support\TemplateHtml;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * "Invia al paziente" of the Diario trattamenti: by email with the treatment as a PDF attached, or
 * on WhatsApp with the text of the treatment already written (sent from WhatsApp by the
 * physiotherapist). Every sending goes to the access log.
 */
class TreatmentNoteSender
{
    /** wa.me links much longer than this are not opened by every browser and phone. */
    public const WHATSAPP_MAX = 4000;

    public static function sendByEmail(TreatmentNote $note): void
    {
        $patient = $note->patient;
        if (blank($patient->email)) {
            throw new InvalidArgumentException('Il paziente non ha un indirizzo email');
        }

        Mail::to($patient->email)->send(new TreatmentNoteMail(
            firstName: trim((string) $patient->first_name),
            date: self::date($note),
            pdf: self::pdf($note),
            filename: 'trattamento-'.$note->treated_on->format('Y-m-d').'.pdf',
            signature: Studio::senderName() ?: (string) Studio::config()['name'],
        ));

        AccessLog::record('treatment_note_sent', $note, ['channel' => 'email']);
    }

    /** The wa.me address with the message ready. */
    public static function whatsappUrl(TreatmentNote $note): string
    {
        $number = $note->patient->whatsappNumber();
        if ($number === null) {
            throw new InvalidArgumentException('Il paziente non ha un cellulare valido');
        }
        $text = self::whatsappText($note);
        if (mb_strlen($text) > self::WHATSAPP_MAX) {
            throw new InvalidArgumentException('Il trattamento è troppo lungo per WhatsApp: invialo per email');
        }

        AccessLog::record('treatment_note_sent', $note, ['channel' => 'whatsapp']);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }

    public static function whatsappText(TreatmentNote $note): string
    {
        $sender = Studio::senderName();

        return 'Ciao '.trim((string) $note->patient->first_name).",\n\n"
            .'ti invio il trattamento del '.self::date($note).":\n\n"
            .self::plainText($note->body)."\n\n"
            .'A presto'.($sender !== '' ? ",\n{$sender}" : '!');
    }

    public static function pdf(TreatmentNote $note): string
    {
        return Pdf::loadView('pdf.treatment-note', [
            'note' => $note,
            'date' => self::date($note),
            'patient' => $note->patient,
            'studio' => (string) Studio::config()['name'],
            'body' => TemplateHtml::sanitize($note->body),
        ])->setPaper('a4')->output();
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
