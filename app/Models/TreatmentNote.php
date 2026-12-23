<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An entry of the "Diario trattamenti" of a patient, with its "Ragionamento clinico" (the three
 * reasoning_* texts). Health data: the texts are encrypted.
 */
class TreatmentNote extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    protected $fillable = ['patient_id', 'number', 'treated_on', 'body', 'created_by', 'reasoning_hypothesis', 'reasoning_response', 'reasoning_next'];

    /** The fields of "Ragionamento clinico", with their labels and what to write. */
    public const REASONING = [
        'reasoning_hypothesis' => ['Ipotesi attuale', 'Cosa penso stia succedendo.'],
        'reasoning_response' => ['Risposta al trattamento', 'Cosa è cambiato dopo la seduta.'],
        'reasoning_next' => ['Prossima seduta', 'Cosa rivalutare, proseguire o modificare.'],
    ];

    public const REASONING_MAX = 5000;

    /** The field written with the editor of the diary (HTML, sanitized); the others are plain text. */
    public const REASONING_EDITOR = 'reasoning_next';

    /** Never serialize the encrypted texts by accident (JSON, logs, dumps). */
    protected $hidden = ['body', 'reasoning_hypothesis', 'reasoning_response', 'reasoning_next'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'treated_on' => 'date',
            'body' => 'encrypted',
            'reasoning_hypothesis' => 'encrypted',
            'reasoning_response' => 'encrypted',
            'reasoning_next' => 'encrypted',
        ];
    }

    public function hasReasoning(): bool
    {
        return collect(array_keys(self::REASONING))->contains(fn (string $field) => filled($this->{$field}));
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
