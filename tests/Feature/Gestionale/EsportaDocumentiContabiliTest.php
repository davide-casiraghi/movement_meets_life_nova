<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Contabilita;
use App\Jobs\BuildAccountingExport;
use App\Models\AccountingExport;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Gestionale\AccountingExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

/** Contabilità › ⋮ › "Esporta documenti contabili". */
class EsportaDocumentiContabiliTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake(AccountingExport::DISK);
        Carbon::setTestNow('2026-11-26 10:00:00');
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi']);
    }

    #[Test]
    public function thePopupHasTheDocumentsThePeriodAndTheFormats(): void
    {
        Livewire::test(Contabilita::class)
            ->callAction('exportDocuments')
            ->assertSet('exportDocuments', 'active')
            ->assertSet('exportFormat', 'pdf')
            ->assertSet('exportStart', '2026-01-01')
            ->assertSet('exportEnd', '2026-12-31')
            ->assertSee(['Esporta documenti contabili', 'Nuova richiesta', 'Le mie richieste', 'Quali documenti vuoi esportare?', 'Emesse ai tuoi pazienti', 'Ricevute dai fornitori'])
            ->assertSee(['Mese scorso', 'Anno 2026', 'Anno 2025', 'Data inizio', 'Data fine'])
            ->assertSee(['Un riepilogo in tabella, da aprire con Excel o Numbers', 'I file XML in formato FatturaPA, da girare al commercialista', '(in arrivo)', 'Invia richiesta'])
            ->call('setExportPeriod', 'last_month')
            ->assertSet('exportStart', '2026-10-01')
            ->assertSet('exportEnd', '2026-10-31')
            ->call('setExportPeriod', 'last_year')
            ->assertSet('exportStart', '2025-01-01')
            // Fatture passive: PDF and XML, no CSV.
            ->set('exportFormat', 'csv')
            ->set('exportDocuments', 'passive')
            ->assertSet('exportFormat', 'pdf')
            ->assertDontSee('Un riepilogo in tabella')
            // The XML of the fatture attive is not ready yet.
            ->set('exportDocuments', 'active')
            ->set('exportFormat', 'xml')
            ->call('requestExport')
            ->assertHasErrors('exportFormat')
            ->set('exportFormat', 'pdf')
            ->set('exportEnd', '2024-12-31')
            ->call('requestExport')
            ->assertHasErrors(['exportEnd' => 'after_or_equal']);

        $this->assertSame(0, AccountingExport::count());
    }

    #[Test]
    public function aRequestIsSavedAndItsFileMadeAfterTheResponse(): void
    {
        Bus::fake();

        Livewire::test(Contabilita::class)
            ->call('openExport')
            ->set('exportFormat', 'csv')
            ->call('requestExport')
            ->assertHasNoErrors()
            ->assertSet('exportTab', 'requests')
            ->assertNotified('Richiesta inviata')
            ->assertSee(['Fatture attive · CSV', 'Dal 01-01-2026 al 31-12-2026', 'In preparazione'])
            ->assertSeeHtml('wire:poll');

        $export = AccountingExport::sole();
        $this->assertSame(['active', 'csv', 'pending', auth()->id()], [$export->documents, $export->format, $export->status, $export->user_id]);
        Bus::assertDispatchedAfterResponse(BuildAccountingExport::class, fn ($job) => $job->exportId === $export->id);
        $this->assertDatabaseHas('access_logs', ['event' => 'accounting_export_requested']);
    }

    #[Test]
    public function theFattureAttiveInPdfAreAZipOfTheirPdfsInThePeriod(): void
    {
        $this->invoice(['number' => 1, 'issued_on' => '2026-03-10']);
        $this->invoice(['number' => 2, 'issued_on' => '2026-11-10']);
        $this->invoice(['number' => 9, 'year' => 2025, 'issued_on' => '2025-12-31']);
        $this->invoice(['kind' => 'proforma', 'number' => 1, 'issued_on' => '2026-05-01']);

        $export = $this->build('active', 'pdf');

        $this->assertSame(['ready', 2, 'fatture-attive-pdf-01-01-2026-31-12-2026.zip'], [$export->status, $export->document_count, $export->file_name]);
        $this->assertSame(['fattura-sanitaria-1-2026-rossi-mario.pdf', 'fattura-sanitaria-2-2026-rossi-mario.pdf'], $this->zipNames($export));

        // Downloaded by who asked for it.
        $this->get(route('filament.gestionale.accounting-export', $export))->assertOk()
            ->assertHeader('Content-Type', 'application/zip')
            ->assertHeader('Content-Disposition', 'attachment; filename="fatture-attive-pdf-01-01-2026-31-12-2026.zip"');
        $this->assertDatabaseHas('access_logs', ['event' => 'accounting_export_downloaded']);

        // Not by somebody else, even with access to the accounting.
        $other = User::factory()->create();
        $other->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($other)->get(route('filament.gestionale.accounting-export', $export))->assertForbidden();
    }

    #[Test]
    public function theFattureAttiveInCsvAreATable(): void
    {
        $this->invoice(['number' => 1, 'issued_on' => '2026-03-10', 'total' => 152.5, 'paid' => true, 'paid_on' => '2026-03-12', 'customer' => ['name' => 'Rossi Mario', 'fiscal_code' => 'RSSMRA87R05F205X']]);

        $export = $this->build('active', 'csv');
        $csv = $export->contents();

        $this->assertStringStartsWith("\u{FEFF}Numero;Data;Tipo;Cliente;\"Codice fiscale\"", $csv);
        $this->assertStringContainsString('1/2026;10/03/2026;"Fattura sanitaria";"Rossi Mario";RSSMRA87R05F205X;Contanti;Sì;12/03/2026;', $csv);
        $this->assertStringContainsString(';152,50;', $csv);
        $this->assertSame('fatture-attive-csv-01-01-2026-31-12-2026.csv', $export->file_name);
        $this->get(route('filament.gestionale.accounting-export', $export))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    #[Test]
    public function theFatturePassiveAreTheirPdfsOrTheirXmls(): void
    {
        $this->supplierInvoice('Enel', '2026-02-01', xml: true);
        $this->supplierInvoice('Affitto', '2026-04-01', xml: false);
        $this->supplierInvoice('Vecchia', '2025-06-01', xml: true);

        $pdf = $this->build('passive', 'pdf');
        $this->assertSame(['2026-02-01-enel.pdf', '2026-04-01-affitto.pdf'], $this->zipNames($pdf));

        $xml = $this->build('passive', 'xml');
        $this->assertSame(['2026-02-01-enel.xml'], $this->zipNames($xml));
        $this->assertSame('<xml>enel</xml>', $this->zipFile($xml, '2026-02-01-enel.xml'));
    }

    #[Test]
    public function aPeriodWithoutDocumentsHasNoFile(): void
    {
        $export = $this->build('active', 'pdf');

        $this->assertSame(['empty', null], [$export->status, $export->file_path]);
        Livewire::test(Contabilita::class)->set('exportTab', 'requests')->assertSee('Nessun documento nel periodo');
        $this->get(route('filament.gestionale.accounting-export', $export))->assertNotFound();
    }

    #[Test]
    public function requestsAndFilesAreRemovedAfterSevenDays(): void
    {
        $this->invoice(['number' => 1]);
        $export = $this->build('active', 'csv');
        Storage::disk(AccountingExport::DISK)->assertExists($export->file_path);

        Livewire::test(Contabilita::class)->set('exportTab', 'requests')->assertSee(['1 documento', 'Scarica']);

        Carbon::setTestNow(now()->addDays(8));
        Livewire::test(Contabilita::class)->set('exportTab', 'requests')->assertSee('Nessuna richiesta negli ultimi 7 giorni.');
        Artisan::call('model:prune', ['--model' => [AccountingExport::class]]);

        $this->assertModelMissing($export);
        Storage::disk(AccountingExport::DISK)->assertMissing($export->file_path);
    }

    private function build(string $documents, string $format): AccountingExport
    {
        $export = AccountingExport::create(['user_id' => auth()->id(), 'documents' => $documents, 'format' => $format, 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        (new BuildAccountingExport($export->id))->handle();

        return $export->fresh();
    }

    /** @return array<int, string> */
    private function zipNames(AccountingExport $export): array
    {
        $zip = $this->zip($export);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        sort($names);

        return $names;
    }

    private function zipFile(AccountingExport $export, string $name): string
    {
        return $this->zip($export)->getFromName($name);
    }

    private function zip(AccountingExport $export): ZipArchive
    {
        $file = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($file, $export->contents());
        $zip = new ZipArchive;
        $zip->open($file);

        return $zip;
    }

    private function invoice(array $attributes): Invoice
    {
        return Invoice::create([
            'patient_id' => $this->patient->id,
            'type' => 'health',
            'year' => 2026,
            'issued_on' => '2026-11-10',
            'payment_method' => 'cash',
            'tax_regime' => 'RF19',
            'customer' => ['name' => 'Rossi Mario'],
            ...$attributes,
        ]);
    }

    private function supplierInvoice(string $supplier, string $date, bool $xml): SupplierInvoice
    {
        $slug = strtolower($supplier);
        SupplierInvoice::disk()->put("supplier-invoices/{$slug}-pdf", Crypt::encrypt('%PDF '.$slug));
        if ($xml) {
            SupplierInvoice::disk()->put("supplier-invoices/{$slug}-xml", Crypt::encrypt("<xml>{$slug}</xml>"));
        }

        return SupplierInvoice::create([
            'supplier' => $supplier,
            'issued_on' => $date,
            'category' => 'utilities',
            'amount' => 10,
            'file_path' => "supplier-invoices/{$slug}-pdf",
            'file_name' => "{$slug}.pdf",
            'file_size' => 10,
            'xml_path' => $xml ? "supplier-invoices/{$slug}-xml" : null,
            'xml_name' => $xml ? "{$slug}.xml" : null,
            'created_by' => auth()->id(),
        ]);
    }
}
