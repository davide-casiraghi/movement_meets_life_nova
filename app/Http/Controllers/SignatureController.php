<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Services\Gestionale\DocumentSigning;
use App\Services\Gestionale\FormDocuments;
use App\Services\Gestionale\RemoteSigning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as BaseResponse;
use Throwable;

/**
 * The link of "Firma a distanza": who signs confirms the patient's date of birth, reads the
 * documents, chooses the consents and signs with a finger or the mouse (no login). After signing
 * the copy goes by email (if there is an address) and can be downloaded once from the page.
 */
class SignatureController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $signature = SignatureRequest::findByToken($token);

        if (! $signature) {
            return $this->page(['state' => 'invalid']);
        }

        if (! $this->verified($request, $signature)) {
            return $this->page(['state' => 'verify', 'signature' => $signature, 'token' => $token, 'firstName' => $this->firstName($signature)]);
        }

        $patient = $signature->patient;

        return $this->page([
            'state' => 'sign',
            'signature' => $signature,
            'token' => $token,
            'firstName' => $this->firstName($signature),
            'signerName' => FormDocuments::signerLabel($patient, FormDocuments::representative($patient, $signature->signer)),
            'documents' => FormDocuments::filled(array_column($signature->forms, 'key'), $patient, FormDocuments::representative($patient, $signature->signer)),
            'consentTypes' => ConsentType::query()->where('is_active', true)->ordered()->get(),
        ]);
    }

    /** The patient's date of birth: MAX_ATTEMPTS mistakes and the link stops working. */
    public function verify(Request $request, string $token): RedirectResponse
    {
        $signature = SignatureRequest::findByToken($token);
        if (! $signature) {
            return redirect()->route('signature.show', ['token' => $token]);
        }

        // Written GG/MM/AAAA (birth-date-input).
        $request->merge(['birth_date' => \App\Support\ItalianDate::toIso($request->input('birth_date'))]);
        $request->validate(['birth_date' => ['required', 'date_format:Y-m-d']], [
            'birth_date.required' => 'Inserisci la data di nascita.',
            'birth_date.date_format' => 'Scrivi la data di nascita come GG/MM/AAAA, es. 25/03/1980.',
        ]);

        $birthDate = $signature->patient->birth_date;
        if (! $birthDate || ! $birthDate->isSameDay(Carbon::parse($request->input('birth_date')))) {
            $signature->increment('failed_attempts');
            AccessLog::record('signature_wrong_birth_date', $signature->patient, ['attempt' => $signature->failed_attempts]);
            $left = SignatureRequest::MAX_ATTEMPTS - $signature->failed_attempts;

            return back()->withErrors(['birth_date' => $left > 0
                ? "La data non corrisponde. Tentativi rimasti: {$left}."
                : 'La data non corrisponde.']);
        }

        $request->session()->put($this->sessionKey($signature), true);
        $signature->forceFill(['verified_at' => $signature->verified_at ?? now()])->save();
        AccessLog::record('signature_opened', $signature->patient, ['forms' => array_column($signature->forms, 'name')]);

        return redirect()->route('signature.show', ['token' => $token]);
    }

    public function submit(Request $request, string $token): Response|RedirectResponse
    {
        $signature = SignatureRequest::findByToken($token);
        if (! $signature || ! $this->verified($request, $signature)) {
            return redirect()->route('signature.show', ['token' => $token]);
        }

        $types = ConsentType::query()->where('is_active', true)->ordered()->get();
        $consents = [];
        $errors = [];
        foreach ($types as $type) {
            $answer = $request->input("consents.{$type->id}");
            if (! in_array($answer, ['granted', 'denied'], true)) {
                $errors["consents.{$type->id}"] = 'Scegli se acconsenti o no.';
            }
            $consents[$type->id] = $answer === 'granted';
        }
        if (! $request->boolean('read')) {
            $errors['read'] = 'Conferma di aver letto i documenti.';
        }
        if (DocumentSigning::signaturePng($request->input('signature')) === null) {
            $errors['signature'] = 'Firma nel riquadro.';
        }
        if ($errors !== []) {
            return back()->withInput($request->except('signature'))->withErrors($errors);
        }

        $document = DocumentSigning::sign(
            $signature->patient,
            array_column($signature->forms, 'key'),
            $signature->signer,
            $consents,
            (string) $request->input('signature'),
            $signature,
        );

        $emailed = false;
        if (RemoteSigning::signerEmail($document)) {
            try {
                RemoteSigning::sendCopy($document);
                $emailed = true;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $request->session()->forget($this->sessionKey($signature));
        // The copy can be downloaded once from this page (in this browser).
        $request->session()->put('signature.download', $document->id);

        return $this->page([
            'state' => 'done',
            'firstName' => $this->firstName($signature),
            'emailed' => $emailed,
            'downloadUrl' => route('signature.download', ['token' => $token]),
        ]);
    }

    /** "Scarica la copia firmata": once, in the browser that signed. */
    public function download(Request $request, string $token): BaseResponse
    {
        $id = $request->session()->pull('signature.download');
        $document = $id ? SignedDocument::find($id) : null;
        $signature = SignatureRequest::query()->where('token_hash', hash('sha256', $token))->first();
        abort_unless($document && $signature && $signature->signed_document_id === $document->id, 404);

        AccessLog::record('viewed', $document);

        return response($document->pdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.Str::slug('documenti firmati '.$document->signed_at->copy()->setTimezone(config('gestionale.timezone'))->format('d-m-Y')).'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /** Never indexed nor cached: the page belongs to one patient. */
    private function page(array $data): Response
    {
        return response()->view('signature', $data)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    private function firstName(SignatureRequest $signature): string
    {
        return trim((string) RemoteSigning::signer($signature->patient, $signature->signer)?->first_name);
    }

    private function verified(Request $request, SignatureRequest $signature): bool
    {
        return (bool) $request->session()->get($this->sessionKey($signature));
    }

    private function sessionKey(SignatureRequest $signature): string
    {
        return 'signature.verified.'.$signature->id;
    }
}
