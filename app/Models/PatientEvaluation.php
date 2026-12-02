<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An evaluation of a patient ("Valutazioni" of the patient page): a sheet of the
 * Schede di valutazione filled in for the patient. Health data: the content is
 * encrypted and always sanitized HTML.
 */
class PatientEvaluation extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    protected $fillable = ['patient_id', 'title', 'source', 'content', 'created_by', 'updated_by'];

    /** Never serialize the encrypted content by accident (JSON, logs, dumps). */
    protected $hidden = ['content'];

    protected function casts(): array
    {
        return ['content' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $evaluation) => $evaluation->content = TemplateHtml::sanitize($evaluation->content, images: true));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** The questionnaire the patient filled in, when this evaluation comes from "Invia questionario". */
    public function questionnaire(): HasOne
    {
        return $this->hasOne(QuestionnaireRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
