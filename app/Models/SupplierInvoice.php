<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Support\Gestionale\FatturaPa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A "fattura passiva" ("Contabilità > Fatture Passive"): an invoice of a supplier, with its PDF;
 * when imported from the SdI, also the original XML (the legal document) and supplier_vat.
 * `amount` is what is due, VAT included. The PDF is encrypted with the APP_KEY on the private disk
 * (FOLDER, never public, in the nightly backup) under a random name.
 */
class SupplierInvoice extends Model
{
    public const DISK = 'private';

    public const FOLDER = 'supplier-invoices';

    public const MAX_KB = 10240;

    protected $fillable = ['supplier', 'supplier_vat', 'number', 'issued_on', 'category', 'amount', 'notes', 'file_path', 'file_name', 'file_size', 'xml_path', 'xml_name', 'created_by'];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'issued_on' => 'date',
            'amount' => 'decimal:2',
            'file_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The PDF goes with its row.
        static::deleted(fn (self $invoice) => self::disk()->delete(array_filter([$invoice->file_path, $invoice->xml_path])));
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /**
     * Encrypts and stores the PDF; returns the file attributes of the row. The previous PDF
     * (when replaced) is deleted by the caller after saving.
     *
     * @return array{file_path: string, file_name: string, file_size: int}
     */
    public static function storePdf(UploadedFile $file): array
    {
        $path = self::FOLDER.'/'.Str::random(40);
        self::disk()->put($path, Crypt::encrypt($file->get()));

        $name = trim(str_replace(['/', '\\', "\0"], '-', $file->getClientOriginalName())) ?: 'fattura.pdf';

        return ['file_path' => $path, 'file_name' => Str::limit($name, 200, ''), 'file_size' => (int) $file->getSize()];
    }

    /**
     * An electronic invoice received from the SdI (XML or .p7m): the original file and a readable
     * PDF made from it, both encrypted. Returns the attributes of the row, with those read from the XML.
     *
     * @return array<string, mixed>
     */
    public static function storeXml(UploadedFile $file, FatturaPa $fattura): array
    {
        $xmlPath = self::FOLDER.'/'.Str::random(40);
        self::disk()->put($xmlPath, Crypt::encrypt($file->get()));

        $pdf = Pdf::loadView('pdf.fattura-pa', ['fattura' => $fattura])->setPaper('a4')->output();
        $pdfPath = self::FOLDER.'/'.Str::random(40);
        self::disk()->put($pdfPath, Crypt::encrypt($pdf));

        $base = Str::slug(Str::limit($fattura->supplier(), 60, '')).'-'.Str::slug((string) $fattura->number());

        return [
            'supplier' => Str::limit($fattura->supplier(), 150, ''),
            'supplier_vat' => $fattura->supplierVat(),
            'number' => $fattura->number() ? Str::limit($fattura->number(), 50, '') : null,
            'issued_on' => $fattura->date(),
            'amount' => $fattura->total(),
            'file_path' => $pdfPath,
            'file_name' => 'fattura-'.trim($base, '-').'.pdf',
            'file_size' => strlen($pdf),
            'xml_path' => $xmlPath,
            'xml_name' => Str::limit(trim(str_replace(['/', '\\', "\0"], '-', $file->getClientOriginalName())) ?: 'fattura.xml', 200, ''),
        ];
    }

    /** The original XML (or .p7m), decrypted. */
    public function xml(): ?string
    {
        return $this->xml_path ? Crypt::decrypt(self::disk()->get($this->xml_path)) : null;
    }

    /** The PDF, decrypted. */
    public function pdf(): string
    {
        return Crypt::decrypt(self::disk()->get($this->file_path));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
