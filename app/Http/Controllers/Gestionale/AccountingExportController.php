<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\AccountingExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Download of a file of "Esporta documenti contabili": only by who asked for it. Behind the login and 2FA of the panel. */
class AccountingExportController extends Controller
{
    public function __invoke(Request $request, AccountingExport $export): Response
    {
        abort_unless($request->user()?->canAccessAccounting() && $export->user_id === $request->user()->id, 403);
        abort_unless($export->isReady(), 404);

        AccessLog::record('accounting_export_downloaded', null, ['export' => $export->id, 'file' => $export->file_name]);

        return response($export->contents(), 200, [
            'Content-Type' => str_ends_with($export->file_name, '.csv') ? 'text/csv; charset=UTF-8' : 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$export->file_name.'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
