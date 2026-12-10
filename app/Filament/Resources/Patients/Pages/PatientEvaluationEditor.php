<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\EvaluationTemplate;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use Filament\Notifications\Notification;

/**
 * Writing an evaluation of a patient ("Valutazioni" > "Modifica" / a sheet chosen in
 * "Nuova valutazione"), with the editor of the Schede di valutazione. A new evaluation
 * starts from a copy of the sheet (?scheda=tpl:ID or "vuota"; the default
 * sheet otherwise) and exists only once saved.
 */
class PatientEvaluationEditor extends FormTemplateEditor
{
    protected static string $resource = PatientResource::class;

    protected static string $model = PatientEvaluation::class;

    public int $patientId;

    public ?string $source = null;

    public function labels(): array
    {
        return [
            'new' => 'Nuova valutazione',
            'name' => 'Titolo della valutazione',
            'saved' => 'Valutazione salvata',
            'missing' => 'Dai un titolo alla valutazione',
            'back' => 'Torna a '.$this->patient()->full_name,
            'length' => 'Il titolo deve avere tra 2 e 150 caratteri',
            'saved_at' => 'Salvata',
        ];
    }

    protected function nameRules(): array
    {
        return ['required', 'string', 'between:2,150'];
    }

    public function patient(): Patient
    {
        return Patient::withTrashed()->findOrFail($this->patientId);
    }

    protected function backUrl(): string
    {
        return ViewPatient::getUrl(['record' => $this->patientId, 'tab' => 'valutazioni'] + ($this->recordId ? ['valutazione' => $this->recordId] : []));
    }

    public function evaluationTools(): bool
    {
        return true;
    }

    /** The changes are saved by themselves every 15 seconds. */
    public function autosaveSeconds(): ?int
    {
        return 15;
    }

    public function placeholders(): array
    {
        return [];
    }

    /** The evaluation comes from the route ("…/valutazioni/{evaluation}"); "…/valutazioni/nuova" has none. */
    public ?int $evaluationParam = null;

    public function mount(int|string|null $record = null): void
    {
        $evaluation = $this->evaluationParam ?? request()->route('evaluation');
        $patient = Patient::withTrashed()->findOrFail($record);
        abort_unless(auth()->user()->can('view', $patient), 403);
        $this->patientId = $patient->id;

        if ($evaluation !== null) {
            $item = PatientEvaluation::query()->where('patient_id', $patient->id)->findOrFail($evaluation);
            abort_unless(auth()->user()->can('update', $item), 403);
            $item->logView();

            $this->recordId = $item->id;
            $this->name = $item->title;
            $this->content = (string) $item->content;
            $this->source = $item->source;
            $this->savedAt = $item->updated_at?->toIso8601String();

            return;
        }

        abort_unless(auth()->user()->can('create', PatientEvaluation::class), 403);

        [$this->source, $sheetName, $this->content] = self::startingSheet((string) request()->query('scheda', ''));
        $this->name = $patient->evaluations()->exists() ? ($sheetName ?? 'Nuova valutazione') : 'Prima valutazione';
    }

    /**
     * The sheet a new evaluation starts from: [source, name, content].
     * "vuota" is a blank page; nothing (or an unknown sheet) the default sheet.
     *
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    public static function startingSheet(string $choice): array
    {
        if ($choice === 'vuota') {
            return [null, null, ''];
        }

        $sheet = preg_match('/^tpl:(\d+)$/', $choice, $match)
            ? EvaluationTemplate::find((int) $match[1])
            : EvaluationTemplate::query()->where('is_default', true)->first();

        return $sheet ? ['tpl:'.$sheet->id, $sheet->name, (string) $sheet->content] : [null, null, ''];
    }

    public function getTitle(): string
    {
        return $this->name !== '' ? $this->name : $this->labels()['new'];
    }

    /**
     * "Salva", or the automatic save ($auto): that one says nothing when it went well, skips a
     * title not valid yet (it is saved once fixed) and does not leave the page of a new evaluation.
     */
    public function save(string $html, bool $auto = false): bool
    {
        $this->name = trim($this->name);
        $labels = $this->labels();

        if ($auto && ! $this->getErrorBag()->isEmpty()) {
            $this->resetErrorBag();
        }
        if ($auto && (mb_strlen($this->name) < 2 || mb_strlen($this->name) > 150)) {
            return false;
        }

        if ($this->name === '') {
            $this->addError('name', $labels['missing'].'.');
            Notification::make()->title($labels['missing'])->danger()->send();

            return false;
        }

        $this->validate(['name' => $this->nameRules()], ['name.between' => $labels['length']]);

        if ($this->recordId) {
            $evaluation = PatientEvaluation::query()->where('patient_id', $this->patientId)->findOrFail($this->recordId);
            abort_unless(auth()->user()->can('update', $evaluation), 403);
            $evaluation->update(['title' => $this->name, 'content' => $html, 'updated_by' => auth()->id()]);
        } else {
            abort_unless(auth()->user()->can('create', PatientEvaluation::class), 403);
            $evaluation = PatientEvaluation::create([
                'patient_id' => $this->patientId,
                'title' => $this->name,
                'source' => $this->source,
                'content' => $html,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
        }

        $this->content = (string) $evaluation->content;
        $this->savedAt = $evaluation->updated_at?->toIso8601String();

        if ($auto) {
            // A new evaluation stays on the page (no reload while writing): its address becomes the one of the evaluation.
            if (! $this->recordId) {
                $this->recordId = $evaluation->id;
                $this->js('history.replaceState(history.state, "", '.json_encode(PatientResource::getUrl('evaluation', ['record' => $this->patientId, 'evaluation' => $evaluation->id])).')');
            }

            return true;
        }

        Notification::make()->title($labels['saved'])->success()->send();

        if (! $this->recordId) {
            $this->redirect(PatientResource::getUrl('evaluation', ['record' => $this->patientId, 'evaluation' => $evaluation->id]));
        }

        return true;
    }
}
