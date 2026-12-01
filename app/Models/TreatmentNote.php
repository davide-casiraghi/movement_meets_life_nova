<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An entry of the "Diario trattamenti" of a patient. Health data: the text is encrypted. */
class TreatmentNote extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    protected $fillable = ['patient_id', 'number', 'treated_on', 'body', 'created_by'];

    /** Never serialize the encrypted text by accident (JSON, logs, dumps). */
    protected $hidden = ['body'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'treated_on' => 'date',
            'body' => 'encrypted',
        ];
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
