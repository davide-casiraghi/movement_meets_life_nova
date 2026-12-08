<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use App\Models\Patient;
use App\Services\Gestionale\FormDocuments;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * "Anteprima" (the eye) of a form of the Modulistica: the pdf.js viewer of the gestionale for the
 * PDF of FormPdfController (same query: patient, signer, blank). With ?embed=1 it is the compact
 * version shown inside a modal, the page as wide as the modal (no side column of thumbnails).
 */
class FormPreviewController extends Controller
{
    public function __invoke(Request $request, string $form): Response
    {
        abort_unless($request->user()?->can('viewAny', FormTemplate::class), 403);

        if ($request->filled('patient')) {
            abort_unless($request->user()->can('view', Patient::findOrFail($request->integer('patient'))), 403);
        }

        $name = FormDocuments::find($form)['name'] ?? abort(404);
        $query = array_filter($request->only(['patient', 'signer', 'blank']), 'filled');

        return response()->view('filament.gestionale.pdf-viewer', [
            'title' => $name,
            'filename' => Str::slug($name).'.pdf',
            'src' => route('filament.gestionale.forms.pdf', ['form' => $form, ...$query]),
            'embed' => $request->boolean('embed'),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
