<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\Patient;
use App\Models\Scales\ScaleResult;
use App\Scales\Scale;
use App\Scales\Scales;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;

/**
 * A scale of the "Scale di valutazione" filled in by the physiotherapist for a patient
 * ("Nuova valutazione" › a scale, or "Modifica" of a scale in the Valutazioni tab).
 * Total and interpretation follow the answers; the physiotherapist writes the observations.
 */
class PatientScaleEditor extends Page
{
    protected static string $resource = PatientResource::class;

    protected string $view = 'filament.pages.patient-scale-editor';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    #[Locked]
    public int $patientId;

    #[Locked]
    public string $scaleKey;

    #[Locked]
    public ?int $resultId = null;

    /** @var array<string, ?string> question key => answer */
    public array $answers = [];

    public string $notes = '';

    public ?string $savedAt = null;

    /** The scale and the result come from the route ("…/scale/{scale}/{result}"; "…/nuova" has no result). */
    public ?string $scaleParam = null;

    public int|string|null $resultParam = null;

    public function mount(int|string|null $record = null): void
    {
        $scale = (string) ($this->scaleParam ?? request()->route('scale'));
        $result = $this->resultParam ?? request()->route('result');
        $patient = Patient::withTrashed()->findOrFail($record);
        abort_unless(auth()->user()->can('view', $patient), 403);
        abort_unless($scaleClass = Scales::find($scale), 404);

        $this->patientId = $patient->id;
        $this->scaleKey = $scale;
        $this->answers = array_fill_keys($scaleClass::questionKeys(), null);

        if ($result !== null) {
            $item = $this->result((int) $result);
            abort_unless(auth()->user()->can('update', $item), 403);
            $item->logView();

            $this->resultId = $item->id;
            $this->answers = $item->answers();
            $this->notes = (string) $item->notes;
            $this->savedAt = $item->updated_at?->toIso8601String();

            return;
        }

        abort_unless(auth()->user()->can('create', ScaleResult::class), 403);
    }

    /** @return class-string<Scale> */
    public function scale(): string
    {
        return Scales::find($this->scaleKey);
    }

    public function patient(): Patient
    {
        return Patient::withTrashed()->findOrFail($this->patientId);
    }

    private function result(int $id): ScaleResult
    {
        return $this->scale()::model()::query()->where('patient_id', $this->patientId)->findOrFail($id);
    }

    public function getTitle(): string
    {
        return $this->scale()::name();
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getHeader(): ?View
    {
        return view('filament.gestionale.form-editor-header', [
            'backUrl' => $this->backUrl(),
            'backLabel' => 'Torna a '.$this->patient()->full_name,
            'savedLabel' => $this->savedAt ? $this->savedLabel() : null,
            'saveAction' => 'save',
        ]);
    }

    private function savedLabel(): string
    {
        $at = Carbon::parse($this->savedAt)->setTimezone(config('gestionale.timezone'));
        $day = $at->isSameDay(now(config('gestionale.timezone'))) ? '' : ' il '.$at->format('d/m/Y');

        return 'Salvata'.$day.' alle '.$at->format('H:i');
    }

    public function backUrl(): string
    {
        return ViewPatient::getUrl(['record' => $this->patientId, 'tab' => 'valutazioni']
            + ($this->resultId ? ['scala' => $this->scaleKey.'-'.$this->resultId] : []));
    }

    /** "Salva": the answers chosen (unanswered questions stay empty) and the observations. */
    public function save(): void
    {
        $scale = $this->scale();
        $answers = [];
        foreach ($scale::questionKeys() as $key) {
            $value = $this->answers[$key] ?? null;
            $value = $value === null || $value === '' ? null : (string) $value;
            if ($value !== null && ! $scale::isValidAnswer($key, $value)) {
                Notification::make()->title('Risposta non valida alla domanda '.substr($key, 1))->danger()->send();

                return;
            }
            $answers[$key] = $value;
        }

        $this->validate(['notes' => ['nullable', 'string', 'max:5000']], ['notes.max' => 'Le osservazioni possono avere al massimo 5000 caratteri.']);
        $data = [...$answers, 'notes' => trim($this->notes) === '' ? null : $this->notes, 'updated_by' => auth()->id()];

        if ($this->resultId) {
            $result = $this->result($this->resultId);
            abort_unless(auth()->user()->can('update', $result), 403);
            $result->update($data);
        } else {
            abort_unless(auth()->user()->can('create', ScaleResult::class), 403);
            $result = $scale::model()::create([...$data, 'patient_id' => $this->patientId, 'filled_by' => ScaleResult::FILLED_BY_THERAPIST, 'created_by' => auth()->id()]);
        }

        $this->savedAt = $result->updated_at?->toIso8601String();
        Notification::make()->title('Scala salvata')->success()->send();

        if (! $this->resultId) {
            $this->redirect(PatientResource::getUrl('scale', ['record' => $this->patientId, 'scale' => $this->scaleKey, 'result' => $result->id]));
        }
    }
}
