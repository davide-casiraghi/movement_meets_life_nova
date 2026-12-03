<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\QuestionnaireRequest;
use App\Services\Gestionale\Questionnaires;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Http\Response;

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

        $scale = $questionnaire->scale();
        // The answers given before an error, only the valid ones.
        $old = array_filter((array) $request->old('answers', []), fn ($value, $key) => $scale::isValidAnswer((string) $key, $value), ARRAY_FILTER_USE_BOTH);

        return $this->page([
            'state' => 'fill',
            'questionnaire' => $questionnaire,
            'token' => $token,
            'title' => $scale::name(),
            'scale' => $scale,
            'answers' => $old,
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
        AccessLog::record('questionnaire_opened', $questionnaire->patient, ['sheet' => $questionnaire->scale()::name()]);

        return redirect()->route('questionnaire.show', ['token' => $token]);
    }

    public function submit(Request $request, string $token): Response|RedirectResponse
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);
        if (! $questionnaire || ! $this->verified($request, $questionnaire)) {
            return redirect()->route('questionnaire.show', ['token' => $token]);
        }

        $input = (array) $request->input('answers', []);
        $answers = Questionnaires::validAnswers($questionnaire->scale(), $input);

        if ($answers === null) {
            $missing = collect($questionnaire->scale()::questionKeys())->contains(fn (string $key) => blank($input[$key] ?? null));

            return back()->withInput()->withErrors(['answers' => $missing
                ? 'Rispondi a tutte le domande.'
                : 'Alcune risposte non sono valide: controllale e invia di nuovo.']);
        }

        Questionnaires::complete($questionnaire, $answers);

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
}
