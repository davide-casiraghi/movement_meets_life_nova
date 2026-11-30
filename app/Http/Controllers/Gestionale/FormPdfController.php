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
 * PDF of a form of the Modulistica, shown in the browser: the preview of the
 * form (bare placeholders) or, with ?patient=, the form filled for a patient.
 * Registered in the gestionale panel, behind its login and 2FA.
 */
class FormPdfController extends Controller
{
    public function __invoke(Request $request, string $form): Response
    {
        abort_unless($request->user()?->can('viewAny', FormTemplate::class), 403);

        $patient = null;

        if ($request->filled('patient')) {
            $patient = Patient::findOrFail($request->integer('patient'));
            abort_unless($request->user()->can('view', $patient), 403);
        }

        $name = FormDocuments::find($form)['name'] ?? abort(404);
        $pdf = FormDocuments::generate([$form], $patient, $request->query('signer'), $request->boolean('blank'));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($name).'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
