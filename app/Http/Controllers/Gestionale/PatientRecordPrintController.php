<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\Scales\ScaleResult;
use App\Models\TreatmentNote;
use App\Scales\Scales;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * "Stampa cartella" of the patient page: the evaluations (sheets and scales) and the treatment
 * diary, oldest first, in a page that opens the print dialog (or "Salva come PDF").
 */
class PatientRecordPrintController extends Controller
{
    public function __invoke(Request $request, int $patient): Response
    {
        $patient = Patient::withTrashed()->findOrFail($patient);
        $user = $request->user();
        abort_unless(
            $user?->can('view', $patient)
                && $user->can('viewAny', PatientEvaluation::class)
                && $user->can('viewAny', ScaleResult::class)
                && $user->can('viewAny', TreatmentNote::class),
            403,
        );

        $evaluations = PatientEvaluation::query()->where('patient_id', $patient->id)->with('author')->get()
            ->concat(collect(Scales::all())->flatMap(fn (string $scale) => $scale::model()::query()->where('patient_id', $patient->id)->with('author')->get()))
            ->sortBy(fn ($item) => [$item->created_at?->timestamp ?? 0, $item->id])
            ->values();

        $notes = TreatmentNote::query()->where('patient_id', $patient->id)->with('author')
            ->orderBy('treated_on')->orderBy('number')
            ->get();

        AccessLog::record('record_printed', $patient, ['evaluations' => $evaluations->count(), 'treatments' => $notes->count()]);

        return response()->view('filament.gestionale.patient-record-print', [
            'patient' => $patient,
            'evaluations' => $evaluations,
            'notes' => $notes,
            'timezone' => config('gestionale.timezone'),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
