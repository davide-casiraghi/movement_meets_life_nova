<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use App\Models\Patient;
use App\Services\Gestionale\FormDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Genera" of the Modulistica (and of the patient page): the forms filled for a patient (or
 * blank), shown with pdf.js in another tab. show(): the viewer page; pdf(): the PDF it loads
 * (generating it is written in the access log). Behind the login and 2FA of the gestionale.
 */
class GeneratedFormsController extends Controller
{
    public function show(Request $request): Response
    {
        [$forms, $patient] = $this->resolve($request);

        return response()->view('filament.gestionale.pdf-viewer', [
            'title' => $this->name($forms, $patient),
            'filename' => Str::slug($this->name($forms, $patient)).'.pdf',
            'src' => route('filament.gestionale.forms.generated.pdf', $request->query()),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }

    public function pdf(Request $request): Response
    {
        [$forms, $patient] = $this->resolve($request);
        $blank = $request->boolean('blank');

        return response(FormDocuments::generate($forms, $patient, $blank ? null : $request->query('signer'), $blank), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($this->name($forms, $patient)).'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array{0: array<int, string>, 1: ?Patient} the forms (with a text) and the patient (null: blank) */
    private function resolve(Request $request): array
    {
        abort_unless($request->user()?->can('viewAny', FormTemplate::class), 403);

        $ready = FormDocuments::readyForms();
        $forms = array_values(array_unique(array_filter((array) $request->query('forms', []), fn ($key) => is_string($key) && isset($ready[$key]))));
        abort_if($forms === [], 404);

        $patient = null;
        if (! $request->boolean('blank')) {
            $patient = Patient::findOrFail($request->integer('patient'));
            abort_unless($request->user()->can('view', $patient), 403);
        }

        return [$forms, $patient];
    }

    private function name(array $forms, ?Patient $patient): string
    {
        $name = count($forms) === 1 ? FormDocuments::find($forms[0])['name'] : 'Modulistica';

        return $name.($patient ? ' - '.$patient->full_name : '');
    }
}
