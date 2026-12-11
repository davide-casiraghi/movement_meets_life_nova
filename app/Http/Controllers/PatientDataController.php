<?php

namespace App\Http\Controllers;

use App\Filament\Support\FormHelpers;
use App\Models\AccessLog;
use App\Models\PatientDataRequest;
use App\Services\Gestionale\PatientDataRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The link of "Chiedi i dati al paziente": the patient fills in codice fiscale and address for the
 * invoices (no login: the link is the key, it expires and works once). The page shows nothing about
 * the patient but the first name: the fields start empty. Every opening goes to the access log.
 */
class PatientDataController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $dataRequest = PatientDataRequest::findByToken($token);
        if (! $dataRequest) {
            return $this->page(['state' => 'invalid']);
        }

        AccessLog::record('patient_data_opened', $dataRequest->patient);

        return $this->page([
            'state' => 'fill',
            'token' => $token,
            'firstName' => $dataRequest->patient->first_name,
            'countries' => FormHelpers::countryOptions(),
            'askEmail' => PatientDataRequests::asksEmail($dataRequest->patient),
            'contactPreferences' => collect(\App\Enums\ContactPreference::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all(),
            'comuni' => array_map([\App\Support\ComuniItaliani::class, 'label'], \App\Support\ComuniItaliani::all()),
        ]);
    }

    public function submit(Request $request, string $token): Response|RedirectResponse
    {
        $dataRequest = PatientDataRequest::findByToken($token);
        if (! $dataRequest) {
            return redirect()->route('patient-data.show', ['token' => $token]);
        }

        $data = PatientDataRequests::validate($dataRequest->patient, (array) $request->only(PatientDataRequests::INPUTS));
        PatientDataRequests::complete($dataRequest, $data);

        return $this->page(['state' => 'done', 'firstName' => $dataRequest->patient->first_name]);
    }

    /** Never indexed nor cached: the page belongs to one patient. */
    private function page(array $data): Response
    {
        return response()->view('patient-data', $data)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }
}
