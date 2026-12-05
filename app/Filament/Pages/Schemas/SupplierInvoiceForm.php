<?php

namespace App\Filament\Pages\Schemas;

use App\Enums\ExpenseCategory;
use App\Filament\Support\FormHelpers;
use App\Models\SupplierInvoice;
use App\Support\Gestionale\FatturaPa;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Modal "Nuova fattura passiva" / "Modifica fattura passiva" of "Contabilità > Fatture Passive".
 * The file is a PDF, or the electronic invoice received from the SdI (XML or signed .p7m, downloaded
 * from "Fatture e Corrispettivi"): then supplier, number, date and amount are read from it and a
 * readable PDF is made. The upload field does not store the file (storeFiles(false)):
 * SupplierInvoice encrypts it.
 */
class SupplierInvoiceForm
{
    public const MIME_TYPES = ['application/pdf', 'text/xml', 'application/xml', 'application/pkcs7-mime', 'application/x-pkcs7-mime', 'application/pkcs7-signature', 'application/octet-stream', 'text/plain'];

    public static function schema(bool $editing = false): array
    {
        return [
            FileUpload::make('file')
                ->label($editing ? FormHelpers::optional('Sostituisci il file') : 'Fattura (PDF, XML o P7M)')
                ->helperText($editing
                    ? 'Lascia vuoto per tenere il file caricato.'
                    : 'Il PDF, oppure la fattura elettronica (XML o .p7m) scaricata da Fatture e Corrispettivi: i dati si compilano da soli. Fino a 10MB.')
                ->acceptedFileTypes(self::MIME_TYPES)
                ->maxSize(SupplierInvoice::MAX_KB)
                ->storeFiles(false)
                ->required(! $editing)
                ->live()
                ->rules([fn (): Closure => function (string $attribute, $value, Closure $fail) {
                    if ($value instanceof UploadedFile && self::kind($value) === null) {
                        $fail('Carica un PDF, oppure la fattura elettronica in XML o .p7m.');
                    }
                }])
                // An XML: fills in the fields from the electronic invoice.
                ->afterStateUpdated(function ($state, Set $set) {
                    $file = self::file($state);
                    if (! $file || self::kind($file) !== 'xml') {
                        return;
                    }
                    $fattura = self::read($file);
                    if ($fattura) {
                        $set('supplier', mb_substr($fattura->supplier(), 0, 150));
                        $set('number', $fattura->number() ? mb_substr($fattura->number(), 0, 50) : null);
                        $set('issued_on', $fattura->date());
                        $set('amount', $fattura->total() !== null ? FormHelpers::formatPrice($fattura->total()) : null);
                    }
                }),
            Grid::make(2)->schema([
                TextInput::make('supplier')
                    ->label('Fornitore')
                    ->placeholder('Es. Mario Rossi Commercialista')
                    ->required()
                    ->maxLength(150),
                TextInput::make('number')
                    ->label(FormHelpers::optional('Numero fattura'))
                    ->placeholder('Es. 25/2026')
                    ->maxLength(50),
            ]),
            Grid::make(2)->schema([
                DatePicker::make('issued_on')
                    ->label('Data fattura')
                    ->native(false)
                    ->displayFormat('d-m-Y')
                    ->suffixIcon(Heroicon::CalendarDays)
                    ->default(today())
                    ->required(),
                Select::make('category')
                    ->label('Categoria')
                    ->options(ExpenseCategory::class)
                    ->placeholder('Seleziona una categoria')
                    ->native()
                    ->required(),
            ]),
            TextInput::make('amount')
                ->label('Importo')
                ->placeholder('Es 122,00€')
                ->required()
                ->regex(FormHelpers::PRICE_REGEX)
                ->validationMessages(['regex' => 'Inserisci un importo valido, es. 122,00'])
                ->hintIcon(Heroicon::InformationCircle, tooltip: 'Il totale della fattura, IVA inclusa.'),
            Textarea::make('notes')
                ->label(FormHelpers::optional('Note'))
                ->rows(2)
                ->maxLength(500),
        ];
    }

    /** Values of an invoice for the edit modal (amount as "122,00"). */
    public static function fill(SupplierInvoice $invoice): array
    {
        return [
            'supplier' => $invoice->supplier,
            'number' => $invoice->number,
            'issued_on' => $invoice->issued_on?->format('Y-m-d'),
            'category' => $invoice->category?->value,
            'amount' => FormHelpers::formatPrice($invoice->amount),
            'notes' => $invoice->notes,
        ];
    }

    /**
     * Form data -> model attributes; with a new file, it is encrypted and stored (an XML also with its
     * readable PDF). The fields of the form win over the ones read from the XML (they could be corrected).
     */
    public static function attributes(array $data): array
    {
        $file = self::file($data['file'] ?? null);
        unset($data['file']);

        $attributes = [...$data, 'amount' => FormHelpers::parsePrice($data['amount'])];
        if (! $file) {
            return $attributes;
        }

        if (self::kind($file) === 'xml') {
            $fattura = self::read($file) ?? throw new InvalidArgumentException('Fattura elettronica non leggibile.');
            $stored = SupplierInvoice::storeXml($file, $fattura);
            $attributes = [...$attributes, ...collect($stored)->only(['supplier_vat', 'file_path', 'file_name', 'file_size', 'xml_path', 'xml_name'])->all()];
        } else {
            $attributes = [...$attributes, ...SupplierInvoice::storePdf($file), 'supplier_vat' => null, 'xml_path' => null, 'xml_name' => null];
        }

        if (method_exists($file, 'delete')) {
            // The temporary upload of Livewire (not encrypted).
            $file->delete();
        }

        return $attributes;
    }

    /** The XML of a new file, to find an invoice already imported. */
    public static function fatturaOf(array $data): ?FatturaPa
    {
        $file = self::file($data['file'] ?? null);

        return $file && self::kind($file) === 'xml' ? self::read($file) : null;
    }

    /** "pdf", "xml" (FatturaPA, also .p7m) or null. */
    public static function kind(UploadedFile $file): ?string
    {
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 1024);
        if (str_starts_with($head, '%PDF')) {
            return 'pdf';
        }

        return self::read($file) ? 'xml' : null;
    }

    private static function read(UploadedFile $file): ?FatturaPa
    {
        try {
            return FatturaPa::fromFile((string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** One file (storeFiles(false) gives the temporary upload itself, or a list of one). */
    private static function file(mixed $state): ?UploadedFile
    {
        return $state instanceof UploadedFile ? $state : collect(is_array($state) ? $state : [])->first(fn ($file) => $file instanceof UploadedFile);
    }
}
