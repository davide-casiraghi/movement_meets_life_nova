<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\PatientEvaluation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** "Stampa" of an evaluation of the patient page: a page that opens the print dialog. */
class PatientEvaluationPrintController extends Controller
{
    public function __invoke(Request $request, int $patient, int $evaluation): Response
    {
        $evaluation = PatientEvaluation::query()->where('patient_id', $patient)->with('patient')->findOrFail($evaluation);
        abort_unless($request->user()?->can('view', $evaluation) && $request->user()->can('view', $evaluation->patient), 403);

        AccessLog::record('evaluation_printed', $evaluation);

        return response()->view('filament.gestionale.patient-evaluation-print', [
            'evaluation' => $evaluation,
            'timezone' => config('gestionale.timezone'),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
