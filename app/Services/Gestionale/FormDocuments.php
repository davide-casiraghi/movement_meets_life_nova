<?php

namespace App\Services\Gestionale;

use App\Support\Gestionale\Studio;
use App\Models\AccessLog;
use App\Models\FormTemplate;
use App\Models\Patient;
use App\Models\PatientRepresentative;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Forms of the Modulistica turned into PDF documents.
 *
 * A form is named by a key: "lib:<key>" for the Libreria Standard
 * (config('gestionale.form_library'), HTML in resources/forms) and "tpl:<id>"
 * for a template written in the editor. Its {{placeholders}} are replaced with
 * the data of the patient and of the practice; without a patient they stay as
 * they are (preview), or become blank lines to fill in by hand ("Genera vuoti").
 */
class FormDocuments
{
    private const BLANK = '______________________________';

    /** @return array{key: string, name: string, updated_on: Carbon, html: ?string}|null  html is null for a form not written yet */
    public static function find(string $key): ?array
    {
        [$source, $id] = array_pad(explode(':', $key, 2), 2, '');

        if ($source === 'lib' && is_array($form = config("gestionale.form_library.{$id}"))) {
            $file = filled($form['file'] ?? null) ? resource_path('forms/'.basename($form['file'])) : null;

            return [
                'key' => $key,
                'name' => $form['name'],
                'updated_on' => Carbon::parse($form['updated_on']),
                'html' => $file && is_file($file) ? file_get_contents($file) : null,
            ];
        }

        if ($source === 'tpl' && ctype_digit($id) && $template = FormTemplate::find($id)) {
            return [
                'key' => $key,
                'name' => $template->name,
                'updated_on' => $template->updated_at,
                'html' => (string) $template->content,
            ];
        }

        return null;
    }

    /**
     * Values of the placeholders. Keys missing from the result stay as they are.
     *
     * @return array<string, string>
     */
    public static function values(?Patient $patient = null, ?PatientRepresentative $representative = null, bool $blank = false, array $consents = [], bool $hideBoxes = false): array
    {
        $studio = Studio::config();

        $values = self::consentBoxes($consents, $hideBoxes) + [
            'fisioterapista.nome_completo' => (string) ($studio['practitioner'] ?: auth()->user()?->getFilamentName()),
            'studio.nome' => (string) $studio['name'],
            'studio.indirizzo' => self::visitAddress(),
            'studio.albo' => (string) $studio['register_number'],
            'studio.professione' => (string) ($studio['profession'] ?? ''),
            'data_odierna' => now(config('gestionale.timezone'))->format('d/m/Y'),
        ];

        $personKeys = collect(config('gestionale.form_placeholders'))
            ->flatMap(fn (array $group) => array_keys($group))
            ->filter(fn (string $key) => str_starts_with($key, 'paziente.') || str_starts_with($key, 'rappresentante.'));

        if ($blank) {
            return $values + $personKeys->mapWithKeys(fn (string $key) => [$key => self::BLANK])->all();
        }

        if ($patient) {
            $values += [
                'paziente.nome_completo' => $patient->full_name,
                'paziente.nome' => (string) $patient->first_name,
                'paziente.cognome' => (string) $patient->last_name,
                'paziente.codice_fiscale' => (string) $patient->fiscal_code,
                'paziente.data_nascita' => (string) $patient->birth_date?->format('d/m/Y'),
                'paziente.luogo_nascita' => trim($patient->birth_city.($patient->birth_province ? " ({$patient->birth_province})" : '')),
                'paziente.indirizzo' => (string) $patient->address,
                'paziente.indirizzo_completo' => self::fullAddress($patient),
                'paziente.email' => (string) $patient->email,
                'paziente.cellulare' => (string) ($patient->mobile ?: $patient->phone),
                'rappresentante.nome_completo' => (string) $representative?->full_name,
                'rappresentante.codice_fiscale' => (string) $representative?->fiscal_code,
            ];
        }

        return $values;
    }

    /**
     * {{consenso.<key>}} (a system type of the Catalogo Consensi): "SI" and "NO" boxes, the one chosen
     * when signing crossed; both empty in a generated form (to cross with a pen). $hidden: nothing,
     * for the documents shown before signing (the choice is made with the buttons below).
     *
     * @param  array<string, bool>  $consents  ConsentType key => granted
     * @return array<string, HtmlString>
     */
    public static function consentBoxes(array $consents = [], bool $hidden = false): array
    {
        // ☒ / ☐ in DejaVu Sans (in dompdf; Helvetica has no such characters).
        $box = fn (bool $crossed) => '<span style="font-family: \'DejaVu Sans\', sans-serif; font-size: 1.25em;">'.($crossed ? '&#9746;' : '&#9744;').'</span>';

        return \App\Models\ConsentType::query()->whereNotNull('key')->pluck('key')
            ->mapWithKeys(function (string $key) use ($consents, $box, $hidden) {
                $choice = $consents[$key] ?? null;

                return ["consenso.{$key}" => new HtmlString($hidden ? '' : $box($choice === true).' SI &nbsp; '.$box($choice === false).' NO')];
            })
            ->all();
    }

    /** Replaces the {{placeholders}} of a form (the values are escaped, but the consent boxes). */
    public static function fill(string $html, array $values): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-z_]+(?:\.[a-z_]+)?)\s*\}\}/',
            fn (array $match) => array_key_exists($match[1], $values)
                ? ($values[$match[1]] instanceof HtmlString ? $values[$match[1]]->toHtml() : e($values[$match[1]]))
                : $match[0],
            $html,
        );
    }

    /**
     * One PDF with the given forms, one after the other (each starts on a new page).
     *
     * @param  array<int, array{name: string, html: string}>  $documents  already filled
     * @param  array{image: string, date: string, summary: array<string, string>}|null  $signature  the electronic
     *         signature (PNG in base64, date of signing, rows of the last page "Riepilogo della firma elettronica")
     */
    public static function pdf(array $documents, ?string $signer = null, ?array $signature = null): string
    {
        $pdf = Pdf::loadView('pdf.forms', ['documents' => $documents, 'signer' => $signer, 'signature' => $signature])->setPaper('a4');

        // "1 di 2" at the bottom of every page.
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_script(function (int $page, int $pages, $canvas, $fontMetrics) use ($font): void {
            $text = "{$page} di {$pages}";
            $width = $fontMetrics->getTextWidth($text, $font, 7.5);
            $canvas->text(($canvas->get_width() - $width) / 2, $canvas->get_height() - 26, $text, $font, 7.5, [0.2, 0.2, 0.2]);
        });

        return $dompdf->output();
    }

    /**
     * The PDF of the given forms for a patient (or blank / with the bare
     * placeholders when there is no patient). Filling a form with a patient's
     * data is recorded in the access log.
     *
     * @param  array<int, string>  $keys
     * @param  string|null  $signer  "patient" or "rep:<id>" (one of the patient's legal representatives)
     */
    public static function generate(array $keys, ?Patient $patient = null, ?string $signer = null, bool $blank = false): string
    {
        $forms = collect($keys)->map(fn (string $key) => self::find($key))->filter(fn (?array $form) => filled($form['html'] ?? null));
        abort_if($forms->isEmpty(), 404);

        $patient = $blank ? null : $patient;
        $representative = $patient && str_starts_with((string) $signer, 'rep:')
            ? $patient->representatives()->findOrFail((int) substr($signer, 4))
            : null;

        $values = self::values($patient, $representative, $blank);
        $documents = $forms->map(fn (array $form) => ['name' => $form['name'], 'html' => self::fill($form['html'], $values)])->values()->all();

        if ($patient) {
            AccessLog::record('form_generated', $patient, ['forms' => $forms->pluck('name')->values()->all()]);
        }

        return self::pdf($documents, $patient ? self::signerLabel($patient, $representative) : null);
    }

    /**
     * The forms that can be generated (and signed): the Libreria Standard and the templates
     * written in the editor, the ones with a text.
     *
     * @return array<string, string> key => name
     */
    public static function readyForms(): array
    {
        $library = collect(config('gestionale.form_library'))->keys()->map(fn (string $key) => "lib:{$key}");
        $templates = FormTemplate::query()->orderBy('name')->pluck('id')->map(fn (int $id) => "tpl:{$id}");

        return $library->merge($templates)
            ->mapWithKeys(fn (string $key) => [$key => self::find($key)])
            ->filter(fn (?array $form) => filled($form['html'] ?? null))
            ->map(fn (array $form) => $form['name'])
            ->all();
    }

    /**
     * The forms filled with the data of the patient and of who signs.
     *
     * @param  array<int, string>  $keys
     * @param  array<string, bool>  $consents  the choices when signing (ConsentType key => granted): crossed boxes
     * @return array<int, array{key: string, name: string, html: string}>
     */
    public static function filled(array $keys, Patient $patient, ?PatientRepresentative $representative, array $consents = []): array
    {
        // Before signing (no choices yet): no SI / NO boxes, the choice is made with the buttons.
        $values = self::values($patient, $representative, consents: $consents, hideBoxes: $consents === []);

        return collect($keys)
            ->map(fn (string $key) => self::find($key))
            ->filter(fn (?array $form) => filled($form['html'] ?? null))
            ->map(fn (array $form) => ['key' => $form['key'], 'name' => $form['name'], 'html' => self::fill($form['html'], $values)])
            ->values()
            ->all();
    }

    /** The legal representative of "rep:<id>" (null for "patient"). */
    public static function representative(Patient $patient, ?string $signer): ?PatientRepresentative
    {
        return str_starts_with((string) $signer, 'rep:')
            ? $patient->representatives()->findOrFail((int) substr($signer, 4))
            : null;
    }

    /** @return array<string, string> "Chi firma": the patient and their legal representatives. */
    public static function signerOptions(Patient $patient): array
    {
        return ['patient' => self::patientLabel($patient).' — Paziente']
            + $patient->representatives->mapWithKeys(fn (PatientRepresentative $representative) => [
                "rep:{$representative->id}" => $representative->full_name.' — '.($representative->role?->getLabel() ?? 'Rappresentante legale'),
            ])->all();
    }

    /** "Casiraghi Fiorenzo - 07/08/1949" */
    public static function patientLabel(Patient $patient): string
    {
        return $patient->full_name.($patient->birth_date ? ' - '.$patient->birth_date->format('d/m/Y') : '');
    }

    /** "Mario Rossi" or "Anna Rossi, genitore di Mario Rossi" */
    public static function signerLabel(Patient $patient, ?PatientRepresentative $representative): string
    {
        if (! $representative) {
            return $patient->full_name;
        }

        return $representative->full_name.', '.mb_strtolower($representative->role?->getLabel() ?? 'rappresentante legale').' di '.$patient->full_name;
    }

    /** "via don Giovenzana 6/a, Casatenovo (LC), 23880" */
    public static function studioAddress(): string
    {
        $studio = Studio::config();
        $city = trim($studio['city'].($studio['province'] ? " ({$studio['province']})" : ''));

        return implode(', ', array_filter([$studio['street'], $city, $studio['postal_code']]));
    }

    /** Where the patients are received ("corso Vercelli 4, Torino"), for the messages to them and the forms to sign; else the address of the practice. */
    public static function visitAddress(): string
    {
        return trim((string) config('gestionale.visit_address')) ?: self::studioAddress();
    }

    public static function fullAddress(Patient $patient): string
    {
        $city = trim(implode(' ', array_filter([$patient->postal_code, $patient->city])).($patient->province ? " ({$patient->province})" : ''));

        return implode(', ', array_filter([$patient->address, $city]));
    }
}
