<?php

namespace App\Services\Gestionale;

use App\Mail\QuestionnaireMail;
use App\Models\AccessLog;
use App\Models\EvaluationTemplate;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\QuestionnaireRequest;
use App\Support\Gestionale\Studio;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * "Invia questionario": a sheet of the Scale di valutazione marked "Compilabile dal paziente",
 * sent by email or WhatsApp and filled in by the patient on the public page.
 *
 * The patient sends only the chosen value of each question: the answers are written into
 * the sheet here, on the server, after checking that each one is among its options, so no
 * HTML from the browser is ever stored.
 */
class Questionnaires
{
    /** Answer elements of each kind of field, and the class of the chosen one (as in the sheet editor). */
    private const KINDS = [
        'yesno' => ['gest-yn-answer', 'gest-yn-default'],
        'nprs' => ['gest-nprs-value', 'gest-nprs-default'],
        'choice' => ['gest-mc-option', 'gest-mc-default'],
    ];

    /** The sheets that can be sent: the Scale di valutazione ones marked "Compilabile dal paziente". */
    public static function sheets(): Collection
    {
        return EvaluationTemplate::query()->library()->where('patient_fillable', true)->orderBy('name')->get();
    }

    public static function sheet(int|string $id): ?EvaluationTemplate
    {
        return is_numeric($id) ? EvaluationTemplate::query()->library()->where('patient_fillable', true)->find((int) $id) : null;
    }

    /** Why the questionnaire cannot be sent to this patient by this channel, or null. */
    public static function problem(Patient $patient, int|string $sheetId, string $channel): ?string
    {
        $sheet = self::sheet($sheetId);

        return match (true) {
            ! $sheet => 'Scheda non trovata',
            self::fields((string) $sheet->content) === [] => 'La scheda non ha domande da compilare',
            ! in_array($channel, QuestionnaireRequest::CHANNELS, true) => 'Canale non valido',
            $patient->birth_date === null => 'Inserisci la data di nascita del paziente: serve per aprire il questionario',
            $channel === 'email' && blank($patient->email) => 'Il paziente non ha un indirizzo email',
            $channel === 'whatsapp' && $patient->whatsappNumber() === null => 'Il paziente non ha un cellulare valido',
            default => null,
        };
    }

    /**
     * Creates the link and sends it: by email right away, for WhatsApp returns the wa.me URL
     * with the message ready (sent from WhatsApp by the physiotherapist).
     */
    public static function send(Patient $patient, int|string $sheetId, string $channel): ?string
    {
        if ($problem = self::problem($patient, $sheetId, $channel)) {
            throw new InvalidArgumentException($problem);
        }

        $sheet = self::sheet($sheetId);
        [$request, $token] = QuestionnaireRequest::issue($patient, $sheet, $channel);
        $url = $request->url($token);
        $studio = self::studioName();

        AccessLog::record('questionnaire_sent', $patient, ['sheet' => $sheet->name, 'channel' => $channel]);

        if ($channel === 'email') {
            Mail::to($patient->email)->send(new QuestionnaireMail(
                firstName: (string) $patient->first_name,
                studio: $studio,
                url: $url,
                days: QuestionnaireRequest::DAYS,
            ));

            return null;
        }

        // No health data in the message: only the link.
        $text = "Ciao {$patient->first_name}, ".($studio ?: 'lo studio')." ti chiede di compilare un breve questionario: {$url}\n"
            .'Il link vale '.QuestionnaireRequest::DAYS.' giorni e ti verrà chiesta la tua data di nascita.';

        return 'https://wa.me/'.$patient->whatsappNumber().'?text='.rawurlencode($text);
    }

    /**
     * The questions of a sheet, in order: [kind, options (their values)].
     *
     * @return list<array{kind: string, options: list<string>}>
     */
    public static function fields(string $html): array
    {
        [, $xpath, $fields] = self::load($html);

        return array_map(fn (DOMElement $field) => [
            'kind' => $field->getAttribute('data-field'),
            'options' => self::options($xpath, $field),
        ], $fields);
    }

    /**
     * The sheet with the given answers chosen (by position; an empty answer leaves the
     * question open) and its totals computed. Throws when an answer is not an option.
     *
     * @param  array<int, mixed>  $answers
     */
    public static function fill(string $html, array $answers): string
    {
        [$document, $xpath, $fields, $root] = self::load($html);

        foreach ($fields as $i => $field) {
            $value = (string) ($answers[$i] ?? '');
            [$itemClass, $chosenClass] = self::KINDS[$field->getAttribute('data-field')];
            $items = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " '.$itemClass.' ")]', $field);

            if ($value !== '' && ! in_array($value, self::options($xpath, $field), true)) {
                throw new InvalidArgumentException("Risposta non valida alla domanda ".($i + 1));
            }

            foreach ($items as $item) {
                $classes = array_filter(explode(' ', $item->getAttribute('class')), fn ($class) => $class !== '' && $class !== $chosenClass);
                if ($value !== '' && $item->getAttribute('data-value') === $value) {
                    $classes[] = $chosenClass;
                }
                $item->setAttribute('class', implode(' ', $classes));
            }
            $field->setAttribute('data-default', $value);
        }

        self::updateTotals($xpath, $root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    /**
     * The patient's answers become a new evaluation of the patient (encrypted like the
     * others) and the link stops working.
     *
     * @param  array<int, mixed>  $answers
     */
    public static function complete(QuestionnaireRequest $request, array $answers): PatientEvaluation
    {
        $sheet = $request->sheet;
        $name = $sheet->name;
        $content = self::fill((string) $sheet->content, $answers);

        return DB::transaction(function () use ($request, $sheet, $name, $content) {
            $evaluation = PatientEvaluation::create([
                'patient_id' => $request->patient_id,
                'title' => $name.' (compilato dal paziente)',
                'source' => 'tpl:'.$sheet->id,
                'content' => $content,
                'created_by' => null,
            ]);

            $request->forceFill([
                'completed_at' => now(),
                'token_hash' => null,
                'patient_evaluation_id' => $evaluation->id,
            ])->save();

            AccessLog::record('questionnaire_completed', $request->patient, ['sheet' => $name]);

            return $evaluation;
        });
    }

    private static function studioName(): string
    {
        return (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
    }

    /** @return array{0: DOMDocument, 1: DOMXPath, 2: list<DOMElement>, 3: DOMElement} */
    private static function load(string $html): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="gest-questionnaire-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $root = $xpath->query('//div[@id="gest-questionnaire-root"]')->item(0);
        $fields = iterator_to_array($xpath->query('.//*[@data-field="yesno" or @data-field="nprs" or @data-field="choice"]', $root), false);

        return [$document, $xpath, $fields, $root];
    }

    /** @return list<string> */
    private static function options(DOMXPath $xpath, DOMElement $field): array
    {
        $itemClass = self::KINDS[$field->getAttribute('data-field')][0];
        $values = [];
        foreach ($xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " '.$itemClass.' ")]', $field) as $item) {
            $values[] = $item->getAttribute('data-value');
        }

        return $values;
    }

    /**
     * Same rule as the sheet editor: every "Totale" adds up the answers of its section
     * (outside a section: the ones outside any section). SI counts 1, NO 0; NPRS and
     * scelta multipla count their value when it is a number.
     */
    private static function updateTotals(DOMXPath $xpath, DOMElement $root): void
    {
        foreach ($xpath->query('.//*[@data-field="total"]', $root) as $total) {
            $section = $xpath->query('ancestor::*[@data-field="section"][1]', $total)->item(0);
            $fields = $xpath->query('.//*[@data-field="yesno" or @data-field="nprs" or @data-field="choice"]', $section ?? $root);

            $sum = 0;
            foreach ($fields as $field) {
                if (! $section && $xpath->query('ancestor::*[@data-field="section"]', $field)->length > 0) {
                    continue;
                }
                $value = trim($field->getAttribute('data-default'));
                if ($field->getAttribute('data-field') === 'yesno') {
                    $sum += $value === 'si' ? 1 : 0;
                } elseif (preg_match('/^-?\d+(\.\d+)?$/', $value)) {
                    $sum += (float) $value;
                }
            }

            $shown = (string) (round($sum, 2) == (int) round($sum, 2) ? (int) round($sum, 2) : round($sum, 2));
            foreach ($xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " gest-total-value ")]', $total) as $value) {
                $value->nodeValue = $shown;
            }
        }
    }
}
