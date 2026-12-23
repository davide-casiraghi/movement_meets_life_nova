<?php

namespace App\Services\Gestionale;

use App\Models\AccountingExport;
use App\Models\Invoice;
use App\Models\SupplierInvoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Makes the file of a request of "Esporta documenti contabili": a ZIP of the PDFs (or of the XMLs of
 * the fatture passive), or a CSV of the fatture attive. Stored encrypted on the private disk.
 */
class AccountingExporter
{
    public static function build(AccountingExport $export): void
    {
        @set_time_limit(0);

        try {
            $documents = self::documents($export);
            $export->document_count = $documents->count();

            if ($documents->isEmpty()) {
                $export->status = 'empty';
                $export->save();

                return;
            }

            [$contents, $extension] = $export->format === 'csv'
                ? [self::csv($documents), 'csv']
                : [self::zip($export, $documents), 'zip'];

            $path = AccountingExport::FOLDER.'/'.Str::random(40);
            AccountingExport::disk()->put($path, Crypt::encrypt($contents));

            $export->fill([
                'status' => 'ready',
                'file_path' => $path,
                'file_name' => self::filename($export).'.'.$extension,
                'file_size' => strlen($contents),
            ])->save();
        } catch (\Throwable $e) {
            report($e);
            $export->forceFill(['status' => 'failed'])->save();
        }
    }

    /** The documents of the request, by date. */
    public static function documents(AccountingExport $export): Collection
    {
        $period = fn (Builder $query) => $query
            ->whereDate('issued_on', '>=', $export->starts_on)
            ->whereDate('issued_on', '<=', $export->ends_on);

        if ($export->documents === 'active') {
            return Invoice::query()->invoices()->tap($period)->with(['items', 'patient'])
                ->orderBy('issued_on')->orderBy('year')->orderBy('number')->get();
        }

        return SupplierInvoice::query()->tap($period)
            ->when($export->format === 'xml', fn ($query) => $query->whereNotNull('xml_path'))
            ->when($export->format === 'pdf', fn ($query) => $query->whereNotNull('file_path'))
            ->orderBy('issued_on')->orderBy('id')->get();
    }

    /** e.g. "fatture-attive-pdf-01-01-2026-31-12-2026" */
    public static function filename(AccountingExport $export): string
    {
        return Str::slug(AccountingExport::DOCUMENTS[$export->documents][0]).'-'.$export->format
            .'-'.$export->starts_on->format('d-m-Y').'-'.$export->ends_on->format('d-m-Y');
    }

    private static function zip(AccountingExport $export, Collection $documents): string
    {
        $file = tempnam(sys_get_temp_dir(), 'export');
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::OVERWRITE);
        $names = [];

        foreach ($documents as $document) {
            [$name, $contents] = $document instanceof Invoice
                ? [ProformaPdf::filename($document), ProformaPdf::render($document)]
                : self::supplierFile($document, $export->format);

            // Two files with the same name: "-2", "-3"…
            $base = pathinfo($name, PATHINFO_FILENAME);
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $count = $names[$name] = ($names[$name] ?? 0) + 1;
            $zip->addFromString($count > 1 ? "{$base}-{$count}.{$extension}" : $name, $contents);
        }

        $zip->close();
        $contents = file_get_contents($file);
        @unlink($file);

        return $contents;
    }

    /** @return array{string, string} */
    private static function supplierFile(SupplierInvoice $invoice, string $format): array
    {
        $prefix = ($invoice->issued_on?->format('Y-m-d') ?? 'senza-data').'-';

        if ($format === 'xml') {
            return [$prefix.$invoice->xml_name, $invoice->xml()];
        }

        $name = Str::endsWith(Str::lower($invoice->file_name), '.pdf') ? $invoice->file_name : $invoice->file_name.'.pdf';

        return [$prefix.$name, $invoice->pdf()];
    }

    /** The fatture attive in a table (semicolons and comma decimals, as Excel in Italian expects). */
    private static function csv(Collection $invoices): string
    {
        $rows = [['Numero', 'Data', 'Tipo', 'Cliente', 'Codice fiscale', 'Metodo pagamento', 'Pagata', 'Data pagamento', 'Imponibile', 'Contributo', 'IVA', 'Bollo', 'Totale', 'Ritenuta', 'Netto a pagare']];
        $money = fn ($amount) => number_format((float) $amount, 2, ',', '');

        foreach ($invoices as $invoice) {
            $customer = $invoice->customer ?? [];
            $rows[] = [
                $invoice->display_number,
                $invoice->issued_on?->format('d/m/Y'),
                $invoice->type?->getLabel(),
                $invoice->patient?->full_name ?? ($customer['name'] ?? ''),
                $customer['fiscal_code'] ?? '',
                $invoice->payment_method?->getLabel(),
                $invoice->paid ? 'Sì' : 'No',
                $invoice->paid_on?->format('d/m/Y'),
                $money($invoice->taxable_amount),
                $money($invoice->contribution_amount),
                $money($invoice->vat_amount),
                $money($invoice->stamp_charged),
                $money($invoice->total),
                $money($invoice->withholding_amount),
                $money($invoice->net_due),
            ];
        }

        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            // A cell starting with = + - @ is not read as a formula.
            fputcsv($handle, array_map(fn ($cell) => preg_match('/^[=+\-@]/', (string) $cell) ? "'".$cell : (string) $cell, $row), ';', '"', '');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\u{FEFF}".$csv; // BOM: Excel reads the accents
    }
}
