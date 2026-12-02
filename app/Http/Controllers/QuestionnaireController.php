<?php

namespace App\Http\Controllers;

use App\Filament\Pages\SchedeDiValutazione;
use App\Models\AccessLog;
use App\Models\QuestionnaireRequest;
use App\Services\Gestionale\Questionnaires;
use App\Support\TemplateHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * The link of "Invia questionario": the patient confirms the date of birth, then fills in
 * the questionnaire (no login). The page shows nothing about the patient but the first name.
 */
class QuestionnaireController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);

        if (! $questionnaire) {
            return $this->page(['state' => 'invalid']);
        }

        if (! $this->verified($request, $questionnaire)) {
            return $this->page(['state' => 'verify', 'questionnaire' => $questionnaire, 'token' => $token]);
        }

        $html = SchedeDiValutazione::libraryContent($questionnaire->sheet_key);
        $old = (array) $request->old('answers', []);

        return $this->page([
            'state' => 'fill',
            'questionnaire' => $questionnaire,
            'token' => $token,
            'title' => config("gestionale.evaluation_library.{$questionnaire->sheet_key}.name"),
            'sheet' => TemplateHtml::sanitize($old ? $this->safeFill($html, $old) : $html, images: true),
        ]);
    }

    /** Date of birth: MAX_ATTEMPTS mistakes and the link stops working. */
    public function verify(Request $request, string $token): RedirectResponse
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);
        if (! $questionnaire) {
            return redirect()->route('questionnaire.show', ['token' => $token]);
        }

        $request->validate(['birth_date' => ['required', 'date_format:Y-m-d']], [
            'birth_date.required' => 'Inserisci la tua data di nascita.',
            'birth_date.date_format' => 'Inserisci la tua data di nascita.',
        ]);

        $birthDate = $questionnaire->patient->birth_date;
        if (! $birthDate || ! $birthDate->isSameDay(Carbon::parse($request->input('birth_date')))) {
            $questionnaire->increment('failed_attempts');
            AccessLog::record('questionnaire_wrong_birth_date', $questionnaire->patient, ['attempt' => $questionnaire->failed_attempts]);
            $left = QuestionnaireRequest::MAX_ATTEMPTS - $questionnaire->failed_attempts;

            return back()->withErrors(['birth_date' => $left > 0
                ? "La data non corrisponde. Tentativi rimasti: {$left}."
                : 'La data non corrisponde.']);
        }

        $request->session()->put($this->sessionKey($questionnaire), true);
        $questionnaire->forceFill(['verified_at' => $questionnaire->verified_at ?? now()])->save();
        AccessLog::record('questionnaire_opened', $questionnaire->patient, ['sheet' => $questionnaire->sheet_key]);

        return redirect()->route('questionnaire.show', ['token' => $token]);
    }

    public function submit(Request $request, string $token): Response|RedirectResponse
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);
        if (! $questionnaire || ! $this->verified($request, $questionnaire)) {
            return redirect()->route('questionnaire.show', ['token' => $token]);
        }

        $answers = array_values(array_map(fn ($value) => is_string($value) ? $value : '', (array) $request->input('answers', [])));
        $fields = Questionnaires::fields(SchedeDiValutazione::libraryContent($questionnaire->sheet_key));

        if (count($answers) !== count($fields) || in_array('', $answers, true)) {
            return back()->withInput()->withErrors(['answers' => 'Rispondi a tutte le domande.']);
        }

        try {
            Questionnaires::complete($questionnaire, $answers);
        } catch (InvalidArgumentException) {
            return back()->withInput()->withErrors(['answers' => 'Alcune risposte non sono valide: controllale e invia di nuovo.']);
        }

        $request->session()->forget($this->sessionKey($questionnaire));

        return $this->page(['state' => 'done', 'firstName' => $questionnaire->patient->first_name]);
    }

    /** Never indexed nor cached: the page belongs to one patient. */
    private function page(array $data): Response
    {
        return response()->view('questionnaire', $data)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    private function verified(Request $request, QuestionnaireRequest $questionnaire): bool
    {
        return (bool) $request->session()->get($this->sessionKey($questionnaire));
    }

    private function sessionKey(QuestionnaireRequest $questionnaire): string
    {
        return 'questionnaire.verified.'.$questionnaire->id;
    }

    /** The answers given before an error, ignoring the ones that are not valid. */
    private function safeFill(string $html, array $answers): string
    {
        try {
            return Questionnaires::fill($html, array_values($answers));
        } catch (InvalidArgumentException) {
            return $html;
        }
    }
}
