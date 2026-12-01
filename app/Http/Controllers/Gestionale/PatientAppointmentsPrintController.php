<?php

namespace App\Http\Controllers\Gestionale;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** "Stampa" of the patient's "Appuntamenti" tab: a page that opens the print dialog. */
class PatientAppointmentsPrintController extends Controller
{
    public function __invoke(Request $request, int $patient): Response
    {
        $patient = Patient::withTrashed()->findOrFail($patient);
        abort_unless($request->user()?->can('view', $patient) && $request->user()->can('viewAny', Appointment::class), 403);

        $appointments = Appointment::query()
            ->where('patient_id', $patient->id)
            ->where('type', AppointmentType::Work->value)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->orderBy('starts_at')
            ->get();

        AccessLog::record('appointments_printed', $patient);

        return response()->view('filament.gestionale.patient-appointments-print', [
            'patient' => $patient,
            'upcoming' => $appointments->filter(fn (Appointment $a) => $a->starts_at->gt(now()))->values(),
            'past' => $appointments->filter(fn (Appointment $a) => $a->starts_at->lte(now()))->sortByDesc('starts_at')->values(),
            'timezone' => config('gestionale.timezone'),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
