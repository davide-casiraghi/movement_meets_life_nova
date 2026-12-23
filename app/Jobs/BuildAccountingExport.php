<?php

namespace App\Jobs;

use App\Models\AccountingExport;
use App\Services\Gestionale\AccountingExporter;
use Illuminate\Foundation\Bus\Dispatchable;

/** Makes the file of an export after the response ("Invia richiesta" answers at once). */
class BuildAccountingExport
{
    use Dispatchable;

    public function __construct(public int $exportId) {}

    public function handle(): void
    {
        if ($export = AccountingExport::find($this->exportId)) {
            AccountingExporter::build($export);
        }
    }
}
