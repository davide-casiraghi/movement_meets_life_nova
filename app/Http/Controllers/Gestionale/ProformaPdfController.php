<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Gestionale\ProformaPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The PDF of a proforma, shown in the browser ("Apri PDF"). Behind the login and 2FA of the panel. */
class ProformaPdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): Response
    {
        abort_unless($invoice->isProforma(), 404);
        abort_unless($request->user()?->can('view', $invoice), 403);

        $invoice->logView();

        return response(ProformaPdf::render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.ProformaPdf::filename($invoice).'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
