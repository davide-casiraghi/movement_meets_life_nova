<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\BodyChart;
use App\Models\EvaluationTemplate;
use App\Models\PatientEvaluation;
use App\Models\QuestionnaireRequest;
use App\Services\Gestionale\Questionnaires;
use Filament\Notifications\Notification;
use App\Support\Gestionale\Studio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * "Valutazioni" tab of the patient page: the evaluation shown (the default sheet
 * until the first one is saved), the list of the patient's evaluations and the
 * choice of the sheet for a new one. Writing happens in PatientEvaluationEditor.
 */
trait ManagesEvaluationsTab
{
    #[Url(as: 'valutazione')]
    public ?int $evaluationId = null;

    /** The evaluation already written in the access log by this page. */
    public ?int $loggedEvaluationId = null;

    public ?int $loggedBodyChartId = null;

    public function patientEvaluations(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', PatientEvaluation::class), 403);

        return PatientEvaluation::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->with(['author.profile', 'editor.profile', 'questionnaire'])
            ->latest()->latest('id')
            ->get();
    }

    /** The evaluation shown: the one chosen in the list, otherwise the latest. */
    public function shownEvaluation(Collection $evaluations): ?PatientEvaluation
    {
        $evaluation = $evaluations->firstWhere('id', $this->evaluationId) ?? $evaluations->first();

        if ($evaluation && $this->loggedEvaluationId !== $evaluation->id) {
            $evaluation->logView();
            $this->loggedEvaluationId = $evaluation->id;
        }

        return $evaluation;
    }

    public function showEvaluation(int $id): void
    {
        $this->evaluationId = $id;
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
     * the default one first) and "Libreria" (Libreria Standard).
     *
     * @return list<array{key: string, name: string, group: string, date: ?string, time: int, default: bool, url: string}>
     */
    public function evaluationSheets(): array
    {
        $mine = EvaluationTemplate::query()->orderByDesc('is_default')->latest('updated_at')->get()
            ->map(fn (EvaluationTemplate $sheet) => [
                'key' => 'tpl:'.$sheet->id,
                'name' => $sheet->name,
                'group' => 'mine',
                'date' => $sheet->updated_at?->locale('it')->translatedFormat('j M Y'),
                'time' => $sheet->updated_at?->timestamp ?? 0,
                'default' => $sheet->is_default,
            ]);

        $library = collect(config('gestionale.evaluation_library'))
            ->map(fn (array $sheet, string $key) => [
                'key' => 'lib:'.$key,
                'name' => $sheet['name'],
                'group' => 'library',
                'date' => Carbon::parse($sheet['updated_on'])->locale('it')->translatedFormat('j M Y'),
                'time' => Carbon::parse($sheet['updated_on'])->timestamp,
                'default' => false,
            ])->values();

        return $mine->concat($library)
            ->map(fn (array $sheet) => $sheet + ['url' => $this->evaluationEditUrl(sheet: $sheet['key'])])
            ->values()->all();
    }

    /** The "invia" button of an evaluation: not built yet. */
    public function sendEvaluation(): void
    {
        Notification::make()->title('Invio della valutazione disponibile a breve')->info()->send();
    }

    /** The sheets that "Invia questionario" can send: the Libreria standard ones marked "Compilabile dal paziente". */
    public function questionnaireSheets(): array
    {
        return collect(config('gestionale.evaluation_library'))
            ->only(array_keys(Questionnaires::sheets()))
            ->map(fn (array $sheet, string $key) => [
                'key' => $key,
                'name' => $sheet['name'],
                'date' => 'Libreria standard · '.Carbon::parse($sheet['updated_on'])->locale('it')->translatedFormat('j M Y'),
                'time' => Carbon::parse($sheet['updated_on'])->timestamp,
            ])->values()->all();
    }

    /** What the popup of "Invia questionario" needs to know about the patient's contacts. */
    public function questionnaireContacts(): array
    {
        $patient = $this->getRecord();

        return [
            'email' => filled($patient->email),
            'whatsapp' => $patient->whatsappNumber() !== null,
            'birthDate' => $patient->birth_date !== null,
        ];
    }

    /**
     * "Invia questionario": the link to the chosen sheet, by email (sent here) or WhatsApp
     * (returns the wa.me URL with the message ready, opened by the browser). Null when not sent.
     */
    public function sendQuestionnaire(string $sheet, string $channel = 'email'): ?string
    {
        abort_unless(auth()->user()->can('create', PatientEvaluation::class), 403);

        $patient = $this->getRecord();
        if ($problem = Questionnaires::problem($patient, $sheet, $channel)) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        try {
            $url = Questionnaires::send($patient, $sheet, $channel);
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

        return $url;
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
