<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\QuestionnaireRequest;
use App\Services\Gestionale\Questionnaires;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The link of "Invia questionario": the patient opens it and fills in the questionnaire (no
 * login, no other check: the link is the key, it expires and works once). The page shows
 * nothing about the patient but the first name; every opening goes to the access log.
 */
class QuestionnaireController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);

        if (! $questionnaire) {
            return $this->page(['state' => 'invalid']);
        }

        $questionnaire->forceFill(['verified_at' => $questionnaire->verified_at ?? now()])->save();
        AccessLog::record('questionnaire_opened', $questionnaire->patient, ['sheet' => $questionnaire->scale()::name()]);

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

    public function submit(Request $request, string $token): Response|RedirectResponse
    {
        $questionnaire = QuestionnaireRequest::findByToken($token);
        if (! $questionnaire) {
            return redirect()->route('questionnaire.show', ['token' => $token]);
        }

        $input = (array) $request->input('answers', []);
        $answers = Questionnaires::validAnswers($questionnaire->scale(), $input);

        if ($answers === null) {
            $missing = collect($questionnaire->scale()::requiredKeys())->contains(fn (string $key) => blank($input[$key] ?? null));

            return back()->withInput()->withErrors(['answers' => $missing
                ? 'Rispondi a tutte le domande.'
                : 'Alcune risposte non sono valide: controllale e invia di nuovo.']);
        }

        Questionnaires::complete($questionnaire, $answers);

        return $this->page(['state' => 'done', 'firstName' => $questionnaire->patient->first_name]);
    }

    /** Never indexed nor cached: the page belongs to one patient. */
    private function page(array $data): Response
    {
        return response()->view('questionnaire', $data)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }
}
