<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\BodyChart;
use App\Models\EvaluationTemplate;
use App\Models\PatientEvaluation;
use App\Models\QuestionnaireRequest;
use App\Models\Scales\ScaleResult;
use App\Scales\Scales;
use App\Services\Gestionale\Questionnaires;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * "Valutazioni" tab of the patient page: the evaluation shown (the default sheet
 * until the first one is saved), the list of the patient's evaluations and of the
 * scales filled in for them, and the choice of the sheet or scale for a new one.
 * Writing happens in PatientEvaluationEditor (sheets) and PatientScaleEditor (scales).
 */
trait ManagesEvaluationsTab
{
    #[Url(as: 'valutazione')]
    public ?int $evaluationId = null;

    /** A scale filled in for the patient: "<scale>-<id>" (e.g. "roland_morris-3"). */
    #[Url(as: 'scala')]
    public ?string $scaleResultKey = null;

    /** The evaluation (or scale, "<scale>-<id>") already written in the access log by this page. */
    public int|string|null $loggedEvaluationId = null;

    public ?int $loggedBodyChartId = null;

    public function patientEvaluations(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', PatientEvaluation::class), 403);

        return PatientEvaluation::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->with(['author.profile', 'editor.profile'])
            ->latest()->latest('id')
            ->get();
    }

    /** @return Collection<int, ScaleResult> the scales filled in for the patient, the latest first */
    public function patientScaleResults(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', ScaleResult::class), 403);

        return collect(Scales::all())
            ->flatMap(fn (string $scale) => $scale::model()::query()
                ->where('patient_id', $this->getRecord()->getKey())
                ->with(['author.profile', 'editor.profile'])
                ->get())
            ->sortByDesc(fn (ScaleResult $result) => $result->created_at?->timestamp ?? 0)
            ->values();
    }

    /**
     * The list of the tab: evaluations and scales together, the latest first.
     *
     * @return Collection<int, PatientEvaluation|ScaleResult>
     */
    public function evaluationItems(): Collection
    {
        return $this->patientEvaluations()->concat($this->patientScaleResults())
            ->sortByDesc(fn ($item) => $item->created_at?->timestamp ?? 0)
            ->values();
    }

    /** The key of an item of the list: the evaluation id, or "<scale>-<id>" for a scale. */
    public static function itemKey(PatientEvaluation|ScaleResult $item): int|string
    {
        return $item instanceof ScaleResult ? $item::scale()::key().'-'.$item->id : $item->id;
    }

    /** What is shown: the evaluation or scale chosen in the list, otherwise the latest. */
    public function shownEvaluation(Collection $items): PatientEvaluation|ScaleResult|null
    {
        $item = ($this->scaleResultKey ? $items->first(fn ($item) => $item instanceof ScaleResult && self::itemKey($item) === $this->scaleResultKey) : null)
            ?? ($this->evaluationId ? $items->first(fn ($item) => $item instanceof PatientEvaluation && $item->id === $this->evaluationId) : null)
            ?? $items->first();

        if ($item && $this->loggedEvaluationId !== self::itemKey($item)) {
            $item->logView();
            $this->loggedEvaluationId = self::itemKey($item);
        }

        return $item;
    }

    public function showEvaluation(int $id): void
    {
        $this->evaluationId = $id;
        $this->scaleResultKey = null;
    }

    public function showScaleResult(string $key): void
    {
        $this->scaleResultKey = $key;
        $this->evaluationId = null;
    }

    /**
     * "Cancella valutazione" (three dots next to an item of the list): deletes the evaluation or the
     * scale filled in, for good (written in the access log, as every deletion).
     */
    public function deleteEvaluationItem(string $key): void
    {
        $item = $this->evaluationItems()->first(fn ($item) => (string) self::itemKey($item) === $key);
        abort_unless($item && auth()->user()->can('delete', $item), 404);

        $item->delete();

        // It was the one shown: back to the latest.
        if ($this->scaleResultKey === $key || (string) $this->evaluationId === $key) {
            $this->evaluationId = null;
            $this->scaleResultKey = null;
        }

        Notification::make()->title('Valutazione cancellata')->success()->send();
    }

    /** "Osservazioni" of a scale result, saved from the tab (they stay editable after the scale is filled in). */
    public function saveScaleNotes(string $key, ?string $notes): bool
    {
        $result = $this->patientScaleResults()->first(fn (ScaleResult $item) => self::itemKey($item) === $key);
        abort_unless($result && auth()->user()->can('update', $result), 404);

        $notes = trim((string) $notes);
        if (mb_strlen($notes) > 5000) {
            Notification::make()->title('Le osservazioni possono avere al massimo 5000 caratteri')->danger()->send();

            return false;
        }

        $result->update(['notes' => $notes !== '' ? $notes : null, 'updated_by' => auth()->id()]);
        Notification::make()->title('Osservazioni salvate')->success()->send();

        return true;
    }

    public function scaleEditUrl(ScaleResult $result): string
    {
        return PatientResource::getUrl('scale', ['record' => $this->getRecord()->getKey(), 'scale' => $result::scale()::key(), 'result' => $result->id]);
    }

    /** With no evaluation yet: the default sheet, as the first evaluation will start from it. */
    public function defaultSheet(): ?EvaluationTemplate
    {
        return EvaluationTemplate::query()->where('is_default', true)->first();
    }

    public function evaluationEditUrl(?PatientEvaluation $evaluation = null, ?string $sheet = null): string
    {
        return $evaluation
            ? PatientResource::getUrl('evaluation', ['record' => $this->getRecord()->getKey(), 'evaluation' => $evaluation->id])
            : PatientResource::getUrl('new-evaluation', array_filter(['record' => $this->getRecord()->getKey(), 'scheda' => $sheet], fn ($value) => $value !== null));
    }

    public function evaluationPrintUrl(PatientEvaluation $evaluation): string
    {
        return route('filament.gestionale.patient-evaluations.print', ['patient' => $this->getRecord()->getKey(), 'evaluation' => $evaluation->id]);
    }

    /**
     * The sheets of "Schede di valutazione" for "Nuova valutazione": "I miei" (Le mie schede,
     * the default one first) and "Scale di valutazione" (the library).
     *
     * @return list<array{key: string, name: string, group: string, date: ?string, time: int, default: bool, url: string}>
     */
    public function evaluationSheets(): array
    {
        $mine = EvaluationTemplate::query()->orderByDesc('is_default')->latest('updated_at')
            ->get(['id', 'name', 'is_default', 'updated_at'])
            ->map(fn (EvaluationTemplate $sheet) => [
                'key' => 'tpl:'.$sheet->id,
                'name' => $sheet->name,
                'group' => 'mine',
                'date' => $sheet->updated_at?->locale('it')->translatedFormat('j M Y'),
                'time' => $sheet->updated_at?->timestamp ?? 0,
                'default' => $sheet->is_default,
                'url' => $this->evaluationEditUrl(sheet: 'tpl:'.$sheet->id),
            ]);

        $scales = collect(Scales::all())->map(fn (string $scale, string $key) => [
            'key' => 'scale:'.$key,
            'name' => $scale::name(),
            'group' => 'library',
            'date' => Carbon::parse($scale::updatedOn())->locale('it')->translatedFormat('j M Y'),
            'time' => Carbon::parse($scale::updatedOn())->timestamp,
            'default' => false,
            'url' => PatientResource::getUrl('new-scale', ['record' => $this->getRecord()->getKey(), 'scale' => $key]),
        ])->values();

        return $mine->concat($scales)->values()->all();
    }

    /** The "invia" button of an evaluation: not built yet. */
    public function sendEvaluation(): void
    {
        Notification::make()->title('Invio della valutazione disponibile a breve')->info()->send();
    }

    /**
     * The sheets that "Invia questionario" can send: the Scale di valutazione ones marked "Compilabile
     * dal paziente", with their "Descrizione scala" (the same as in Schede di valutazione).
     */
    public function questionnaireSheets(): array
    {
        return collect(Questionnaires::sheets())
            ->map(fn (string $scale, string $key) => [
                'key' => $key,
                'name' => $scale::name(),
                'date' => 'Scale di valutazione · '.Carbon::parse($scale::updatedOn())->locale('it')->translatedFormat('j M Y'),
                'time' => Carbon::parse($scale::updatedOn())->timestamp,
                'subcategory' => $scale::category().' › '.$scale::subcategory(),
                // The messages proposed in "Anteprima del messaggio" for each "Tipo messaggio", with the time of this sheet.
                'messages' => collect(Questionnaires::MESSAGE_TYPES)
                    ->map(fn (string $label, string $type) => Questionnaires::defaultMessage($this->getRecord(), $scale, $type))->all(),
                'description' => view('filament.gestionale.scales.description', ['scale' => $scale])->render(),
            ])->values()->all();
    }

    /**
     * The filter "Sottocategoria" of "Invia questionario": the subcategories of the sheets it can send,
     * grouped by category in the order of Scale::CATEGORIES.
     *
     * @return array<string, list<string>> category => ["Category › Subcategory", ...]
     */
    public function questionnaireSubcategories(): array
    {
        $present = collect(Questionnaires::sheets())->map(fn (string $scale) => [$scale::category(), $scale::subcategory()]);

        return collect(\App\Scales\Scale::SUBCATEGORIES)
            ->map(fn (array $subcategories, string $category) => collect($subcategories)
                ->filter(fn (string $subcategory) => $present->contains([$category, $subcategory]))
                ->map(fn (string $subcategory) => $category.' › '.$subcategory)->values()->all())
            ->filter()->all();
    }

    /** What the popup of "Invia questionario" needs to know about the patient's contacts. */
    public function questionnaireContacts(): array
    {
        $patient = $this->getRecord();

        return [
            'email' => filled($patient->email),
            'whatsapp' => $patient->whatsappNumber() !== null,
            'birthDate' => $patient->birth_date !== null,
            // "Anteprima del messaggio": to whom, and the message proposed.
            'emailAddress' => (string) $patient->email,
            'mobile' => (string) $patient->mobile,
            'linkNote' => Questionnaires::linkNote(),
            'messageMax' => Questionnaires::MESSAGE_MAX,
            'messageTypes' => Questionnaires::MESSAGE_TYPES,
            'subject' => Questionnaires::defaultSubject(),
            'subjectMax' => Questionnaires::SUBJECT_MAX,
        ];
    }

    /**
     * "Invia questionario": the link to the chosen sheet with the message of "Anteprima del
     * messaggio" (the proposed one when null), by email (sent here) or WhatsApp (returns the wa.me
     * URL with the message ready, opened by the browser). Sent by email: '' (the popup closes too).
     * Null when not sent.
     */
    public function sendQuestionnaire(string $sheet, string $channel = 'email', ?string $message = null, ?string $subject = null): ?string
    {
        abort_unless(auth()->user()->can('create', PatientEvaluation::class), 403);

        $patient = $this->getRecord();
        if ($message !== null && blank($message)) {
            Notification::make()->title('Scrivi il messaggio')->danger()->send();

            return null;
        }
        if ($message !== null && mb_strlen($message) > Questionnaires::MESSAGE_MAX) {
            Notification::make()->title('Il messaggio può avere al massimo '.Questionnaires::MESSAGE_MAX.' caratteri')->danger()->send();

            return null;
        }
        if ($channel === 'email' && $subject !== null && blank($subject)) {
            Notification::make()->title('Scrivi l’oggetto dell’email')->danger()->send();

            return null;
        }
        if ($subject !== null && mb_strlen($subject) > Questionnaires::SUBJECT_MAX) {
            Notification::make()->title('L’oggetto può avere al massimo '.Questionnaires::SUBJECT_MAX.' caratteri')->danger()->send();

            return null;
        }
        if ($problem = Questionnaires::problem($patient, $sheet, $channel)) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        try {
            $url = Questionnaires::send($patient, $sheet, $channel, $message, $channel === 'email' ? $subject : null);
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

            return null;
        }

        Notification::make()
            ->title($channel === 'email' ? 'Questionario inviato per email' : 'Messaggio WhatsApp pronto')
            ->body($channel === 'email'
                ? "Il link è stato inviato a {$patient->email} e vale ".QuestionnaireRequest::DAYS.' giorni.'
                : 'Invia il messaggio da WhatsApp. Il link vale '.QuestionnaireRequest::DAYS.' giorni.')
            ->success()->send();

        return $url ?? '';
    }

    /** The latest body chart of the patient (shown in the card and opened by "Apri"). */
    public function latestBodyChart(): ?BodyChart
    {
        abort_unless(auth()->user()->can('viewAny', BodyChart::class), 403);

        $chart = BodyChart::query()->where('patient_id', $this->getRecord()->getKey())->latest()->latest('id')->first();

        if ($chart && $this->loggedBodyChartId !== $chart->id) {
            $chart->logView();
            $this->loggedBodyChartId = $chart->id;
        }

        return $chart;
    }

    /** Saves the drawing ("Salva" of the body chart); a new chart when $id is null. Returns its id. */
    public function saveBodyChart(?int $id, mixed $elements): int
    {
        $elements = BodyChart::clean($elements);

        if ($id) {
            $chart = BodyChart::query()->where('patient_id', $this->getRecord()->getKey())->findOrFail($id);
            abort_unless(auth()->user()->can('update', $chart), 403);
            $chart->update(['elements' => $elements]);
        } else {
            abort_unless(auth()->user()->can('create', BodyChart::class), 403);
            $chart = BodyChart::create(['patient_id' => $this->getRecord()->getKey(), 'elements' => $elements, 'created_by' => auth()->id()]);
        }

        Notification::make()->title('Body chart salvata')->success()->send();

        return $chart->id;
    }
}
