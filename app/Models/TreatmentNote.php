<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An entry of the "Diario trattamenti" of a patient: its sections (FIELDS), written with the
 * editor of the diary. Health data: the texts are encrypted.
 */
class TreatmentNote extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    /**
     * The sections of a treatment, in order: label, what to write, icon (a heroicon, or "history":
     * see patient-diary-section-icon; its color: the CSS of data-section in the theme). "body" is the text of the treatments written before the
     * sections ("Trattamento svolto").
     */
    public const FIELDS = [
        'reasoning_hypothesis' => ['Ipotesi attuale', 'Cosa penso stia succedendo.', 'heroicon-o-light-bulb'],
        'body' => ['Trattamento svolto', null, 'heroicon-o-clipboard-document-check'],
        'reasoning_response' => ['Risposta al trattamento', 'Cosa è cambiato dopo la seduta.', 'heroicon-o-heart'],
        'home_exercises' => ['Esercizi per casa', null, 'heroicon-o-home'],
        'reasoning_next' => ['Prossima seduta', 'Cosa rivalutare, proseguire o modificare.', 'history'],
    ];

    protected $fillable = ['patient_id', 'number', 'treated_on', 'created_by', 'body', 'reasoning_hypothesis', 'reasoning_response', 'home_exercises', 'reasoning_next'];

    /** Never serialize the encrypted texts by accident (JSON, logs, dumps). */
    protected $hidden = ['body', 'reasoning_hypothesis', 'reasoning_response', 'home_exercises', 'reasoning_next'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'treated_on' => 'date',
            'body' => 'encrypted',
            'reasoning_hypothesis' => 'encrypted',
            'reasoning_response' => 'encrypted',
            'home_exercises' => 'encrypted',
            'reasoning_next' => 'encrypted',
        ];
    }

    /**
     * The HTML of a section, sanitized ('' when empty). A plain text (the first "Ragionamento
     * clinico" was written in plain fields) becomes paragraphs.
     */
    public function fieldHtml(string $field): string
    {
        $value = (string) $this->{$field};

        if (trim($value) === '') {
            return '';
        }

        if (! preg_match('/<[a-z][^>]*>/i', $value)) {
            $value = '<p>'.nl2br(e($value), false).'</p>';
        }

        return TemplateHtml::sanitize($value);
    }

    /** @return array<string, string> the HTML of the sections written, in order */
    public function writtenFields(): array
    {
        return collect(array_keys(self::FIELDS))
            ->mapWithKeys(fn (string $field) => [$field => $this->fieldHtml($field)])
            ->filter(fn (string $html) => trim(html_entity_decode(strip_tags($html))) !== '')
            ->all();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
