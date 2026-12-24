<?php

namespace Tests\Feature\Gestionale;

use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Enums\VatCode;
use App\Enums\WithholdingReason;
use App\Enums\WithholdingType;
use App\Filament\Pages\Contabilita;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\CreateProforma;
use App\Filament\Support\ProformaActions;
use App\Mail\ProformaMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContabilitaTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Carbon::setTestNow('2026-11-26 10:00:00');
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1987-10-05']);
        Service::factory()->create(['name' => 'Terapia manuale', 'price' => 50, 'vat_code' => VatCode::N2_2]);
    }

    #[Test]
    public function thePageShowsTheSummaryTabsAndInvoices(): void
    {
        $this->invoice(['number' => 1, 'total' => 152, 'paid' => true]);
        $this->invoice(['number' => 2, 'total' => 50, 'paid' => false]);

        Livewire::test(Contabilita::class)
            ->assertSee(['Contabilità', 'Nuova fattura', 'Novembre 2026', '(Mese corrente)', 'Informazioni generali', '2 documenti emessi', '202,00 €', '152,00 €', 'Da incassare: 1', '75,2% del fatturato'])
            ->assertSee(['Fatture Attive', 'Fatture Passive', 'Proforma', 'Sedute da saldare', 'Spese', 'Cerca cliente...', '1/2026', 'Rossi Mario'])
            ->assertDontSee('Fatture passive sono quelle che ricevi tu dai tuoi fornitori')
            ->set('tab', 'passive')
            ->assertSee('Fatture passive sono quelle che ricevi tu dai tuoi fornitori: affitto dello studio, materiali e attrezzature, software, commercialista, corsi e simili. Rappresentano le tue uscite. Con la fatturazione elettronica arrivano tramite lo SdI e vanno conservate per 10 anni.')
            ->set('tab', 'unpaid_sessions')
            ->assertSee('Nessuna seduta da saldare')
            ->assertDontSee(['Work in progress', 'Fatture passive sono quelle che ricevi tu dai tuoi fornitori']);
    }

    #[Test]
    public function unpaidSessionsAreListedByPatientAndCanBeMarkedPaid(): void
    {
        $bianchi = Patient::factory()->create(['first_name' => 'Anna', 'last_name' => 'Bianchi']);
        $session = fn (Patient $patient, string $start, array $data = []) => Appointment::factory()->create([
            'patient_id' => $patient->id, 'title' => 'Terapia Manuale', 'price' => 50,
            'starts_at' => $start, 'ends_at' => Carbon::parse($start)->addMinutes(30), ...$data,
        ]);

        // Rossi: 2 unpaid (100 €); Bianchi: 1 unpaid but dearer (120 €).
        $first = $session($this->patient, '2026-11-20 09:15:00');
        $session($this->patient, '2026-11-24 09:15:00');
        $session($bianchi, '2024-02-07 09:15:00', ['price' => 120]);
        // Not to settle: paid, future, cancelled, without a price, holidays.
        $paid = $session($this->patient, '2026-11-10 09:15:00', ['paid' => true]);
        $session($this->patient, '2026-12-10 09:15:00');
        $session($this->patient, '2026-11-11 09:15:00', ['status' => \App\Enums\AppointmentStatus::Cancelled]);
        $session($this->patient, '2026-11-12 09:15:00', ['price' => null]);
        $session($this->patient, '2026-11-13 09:15:00', ['type' => \App\Enums\AppointmentType::Holiday]);

        $page = Livewire::test(Contabilita::class)
            ->set('tab', 'unpaid_sessions')
            ->assertSee(['100,00 €', '120,00 €'])
            ->assertSeeInOrder(['Rossi Mario', '100,00', '(2 sedute)', 'Mostra', 'Bianchi Anna', '120,00', '(1 seduta)'])
            ->set('unpaidSort', 'total')
            ->assertSeeInOrder(['Bianchi Anna', 'Rossi Mario'])
            ->set('unpaidSort', 'count')
            ->call('togglePatient', $this->patient->id)
            ->assertSee(['Nascondi', 'Appuntamenti non pagati', 'Terapia Manuale', '24 Nov 2026, 10:15 - 10:45', '20 Nov 2026, 10:15 - 10:45', 'Prezzo'])
            ->assertDontSee('10 Nov 2026');

        $this->assertTrue(AccessLog::where('event', 'unpaid_sessions_viewed')->where('subject_id', $this->patient->id)->exists());

        // Unticked: the paid sessions too.
        $page->call('toggleAllSessions', $this->patient->id)->assertSee('10 Nov 2026')
            ->call('toggleAllSessions', $this->patient->id)->assertDontSee('10 Nov 2026');

        $page->call('setPaid', $first->id, true)
            ->assertNotified('Seduta segnata come pagata')
            ->assertSee('(1 seduta)')
            ->assertDontSee('20 Nov 2026');
        $this->assertTrue($first->fresh()->paid);
        $this->assertTrue(AccessLog::where('event', 'updated')->where('subject_type', $first->getMorphClass())->where('subject_id', $first->id)->exists());

        $page->call('setPaid', $paid->id, false)->assertSee('(2 sedute)');

        // Only sessions to settle can be changed here.
        $future = Appointment::where('starts_at', '2026-12-10 09:15:00')->sole();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(Contabilita::class)->call('setPaid', $future->id, true);
    }

    #[Test]
    public function aProformaIsCreatedWithItsOwnNumbering(): void
    {
        $this->invoice(['number' => 1, 'total' => 100]);

        Livewire::test(Contabilita::class)
            ->set('tab', 'proforma')
            ->assertSee(['Non abbiamo trovato nessun documento', 'Crea il tuo primo proforma', 'Crea nuovo documento']);

        Livewire::test(CreateProforma::class)
            ->assertSee(['Nuovo proforma', 'Informazioni relative al proforma', 'Accettato', 'Termine ultimo pagamento', 'Crea documento'])
            ->assertDontSee('Tipo documento')
            ->assertSchemaStateSet(['number' => 1, 'accepted' => false])
            ->fillForm(['patient_id' => $this->patient->id, 'payment_method' => 'cash', 'due_on' => '2026-12-17'])
            // Quantity, discount, stamp and contribution keep their defaults (text fields: they must start as strings).
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale'], $state['items'])])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertSet('savedProformaId', Invoice::proformas()->value('id'))
            ->mountAction('saved', ['record' => Invoice::proformas()->value('id')])
            ->assertMountedActionModalSee(['Documento salvato!', 'Cosa vuoi fare adesso?', 'Apri PDF', 'Invia per email', 'Torna alla contabilità'])
            // Clicking "Crea documento" again does not create a second proforma.
            ->call('create');
        $this->assertSame(1, Invoice::proformas()->count());

        Livewire::test(CreateProforma::class)
            ->mountAction('sendProforma', ['record' => Invoice::proformas()->value('id')])
            ->assertActionDataSet(['email' => $this->patient->email])
            ->assertMountedActionModalSee(['Invio documento per email', '1/2026', 'Rossi Mario', 'Invia', 'cartella spam']);

        $proforma = Invoice::proformas()->firstOrFail();
        $this->assertSame('1/2026', $proforma->display_number);
        $this->assertFalse($proforma->accepted);
        $this->assertFalse($proforma->paid);
        $this->assertSame('50.00', $proforma->total);
        $this->assertStringContainsString('non costituisce fattura valida', $proforma->central_text);
        $this->assertSame(2, Invoice::nextNumber(2026, Invoice::KIND_PROFORMA));
        $this->assertSame(2, Invoice::nextNumber(2026));

        // The proforma do not count in the summary nor in "Fatture Attive".
        Livewire::test(Contabilita::class)
            ->assertSee('1 documenti emessi')
            ->assertCanNotSeeTableRecords([$proforma])
            ->set('tab', 'proforma')
            ->assertCanSeeTableRecords([$proforma])
            ->assertSee(['Rossi Mario', '17-12-2026', 'NO']);
    }

    #[Test]
    public function aProformaCanBeAcceptedSentDuplicatedAndDeleted(): void
    {
        Mail::fake();
        $proforma = $this->invoice(['kind' => 'proforma', 'number' => 1, 'total' => 52, 'customer' => ['name' => 'Rossi Mario', 'email' => 'mario@example.test']]);
        $proforma->items()->create(['description' => 'Terapia manuale', 'unit_price' => 48.08, 'quantity' => 1, 'vat_code' => 'N2.2', 'total' => 48.08]);

        Livewire::test(Contabilita::class)
            ->set('tab', 'proforma')
            ->callTableColumnAction('accepted', $proforma)
            ->mountTableAction('sendProforma', $proforma)
            ->assertTableActionDataSet(['email' => 'mario@example.test'])
            ->setTableActionData(['email' => 'altro@example.test'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors()
            ->assertNotified('Proforma 1/2026 inviato')
            ->callTableAction('duplicate', $proforma)
            ->assertNotified('Proforma 2/2026 creato');

        $this->assertTrue($proforma->fresh()->accepted);
        $this->assertNotNull($proforma->fresh()->sent_at);
        Mail::assertSent(ProformaMail::class, fn (ProformaMail $mail) => $mail->hasTo('altro@example.test') && $mail->number === '1/2026');
        $this->assertDatabaseHas('access_logs', ['event' => 'proforma_sent', 'subject_id' => $this->patient->id]);

        $copy = Invoice::proformas()->where('number', 2)->firstOrFail();
        $this->assertFalse($copy->accepted);
        $this->assertNull($copy->sent_at);
        $this->assertSame(1, $copy->items()->count());

        $this->get(ProformaActions::pdfUrl($proforma))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        Livewire::test(Contabilita::class)
            ->set('tab', 'proforma')
            ->callTableAction('delete', $copy);
        $this->assertModelMissing($copy);

        // An invoice that is not the last of its year is never deleted, and has no proforma PDF.
        $invoice = $this->invoice(['number' => 1]);
        $this->invoice(['number' => 2]);
        $this->assertFalse(auth()->user()->can('delete', $invoice));
        $this->get(ProformaActions::pdfUrl($invoice))->assertNotFound();
    }

    #[Test]
    public function itCreatesAnInvoiceFromThePriceList(): void
    {
        Livewire::test(CreateInvoice::class)
            ->assertSee(['Nuovo documento contabile', 'Generali', 'Prestazione', 'Tassazione', 'Coordinate bancarie', 'Altro', 'Crea documento'])
            ->assertSchemaStateSet(['number' => 1, 'payment_method' => PaymentMethod::Cash, 'type' => InvoiceType::Health])
            ->fillForm(['patient_id' => $this->patient->id, 'paid' => true, 'stamp_enabled' => true])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale', 'quantity' => '2', 'discount' => '0'], $state['items'])])
            ->assertSee('100,00 €')
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = Invoice::with('items')->firstOrFail();
        $this->assertSame('1/2026', $invoice->display_number);
        $this->assertTrue($invoice->paid);
        $this->assertSame('2026-11-26', $invoice->paid_on->format('Y-m-d'));
        $this->assertSame('50.00', $invoice->items->first()->unit_price);
        $this->assertSame(VatCode::N2_2, $invoice->items->first()->vat_code);
        $this->assertSame('100.00', $invoice->items->first()->total);
        $this->assertSame('96.15', $invoice->taxable_amount);
        $this->assertSame('102.00', $invoice->total);
        $this->assertSame('Rossi Mario', $invoice->customer['name']);
        $this->assertStringContainsString('Legge n. 190/2014', $invoice->central_text);

        // Encrypted at rest; creation logged.
        $this->assertStringNotContainsString('Terapia', DB::table('invoice_items')->value('description'));
        $this->assertStringNotContainsString('Rossi', DB::table('invoices')->value('customer'));
        $this->assertTrue(AccessLog::where('subject_type', Invoice::class)->where('event', 'created')->exists());

        // The next one gets number 2.
        Livewire::test(CreateInvoice::class)->assertSchemaStateSet(['number' => 2]);
    }

    #[Test]
    public function anElectronicInvoiceAsksWhereTheSdiDeliversIt(): void
    {
        $this->patient->update(['recipient_code' => 'ABC1234', 'pec' => 'rossi@pec.it']);

        $page = Livewire::test(CreateInvoice::class)
            ->assertDontSee('Codice destinatario')
            ->fillForm(['patient_id' => $this->patient->id])
            ->fillForm(['type' => 'electronic'])
            ->assertSee(['Tipo cliente', 'Privato', 'Codice destinatario', 'PEC destinatario', 'destinatario@pec.it', 'Specifica la tipologia di cliente.', 'Il codice destinatario contiene 6 caratteri per la PA e 7 per i privati.', 'Indirizzo di posta elettronica certificata del destinatario.'])
            // From the patient.
            ->assertSchemaStateSet(['client_type' => 'private', 'recipient_code' => 'ABC1234', 'recipient_pec' => 'rossi@pec.it'])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale', 'quantity' => '1', 'discount' => '0'], $state['items'])]);

        // Required, 7 characters; 6 for the pubblica amministrazione.
        $page->fillForm(['recipient_code' => ''])->call('create')->assertHasFormErrors(['recipient_code' => 'required']);
        $page->fillForm(['recipient_code' => 'ABC12'])->call('create')->assertHasFormErrors(['recipient_code']);
        $page->fillForm(['client_type' => 'public_administration', 'recipient_code' => 'ABC1234'])->call('create')->assertHasFormErrors(['recipient_code']);
        $page->fillForm(['recipient_code' => 'uf3k2m', 'recipient_pec' => 'ente@pec.it'])->call('create')->assertHasNoFormErrors();

        $invoice = Invoice::invoices()->sole();
        $this->assertSame(['public_administration', 'UF3K2M', 'ente@pec.it'], [$invoice->customer['client_type'], $invoice->customer['recipient_code'], $invoice->customer['pec']]);
        // The patient is not changed.
        $this->assertSame('ABC1234', $this->patient->fresh()->recipient_code);

        // Duplica: the same recipient.
        Livewire::withQueryParams(['duplica' => $invoice->id])->test(CreateInvoice::class)
            ->assertSchemaStateSet(['client_type' => 'public_administration', 'recipient_code' => 'UF3K2M', 'recipient_pec' => 'ente@pec.it']);
    }

    #[Test]
    public function aCreditNoteAlsoAsksForTheInvoiceItRefersTo(): void
    {
        $this->patient->update(['recipient_code' => 'ABC1234']);

        $page = Livewire::test(CreateInvoice::class)
            ->fillForm(['patient_id' => $this->patient->id, 'type' => 'electronic'])
            ->assertDontSee(['Num ft. riferimento', 'A cosa serve la nota di credito'])
            ->assertSee('serve ad annullare o correggere una fattura già emessa')
            ->fillForm(['type' => 'credit_note'])
            ->assertSee(['A cosa serve la nota di credito', 'non si può cancellare né modificare', 'Stesso cliente', 'scritto in positivo'])
            ->assertSee(['Tipo cliente', 'Codice destinatario', 'PEC destinatario', 'Num ft. riferimento', 'Es. 01/2022', 'Data ft. riferimento', 'Indicare il numero della fattura di riferimento', 'Indicare la data della fattura di riferimento.'])
            ->assertSchemaStateSet(['recipient_code' => 'ABC1234'])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale', 'quantity' => '1', 'discount' => '0'], $state['items'])]);

        // Optional; not after the credit note.
        $page->fillForm(['reference_number' => '3/2026', 'reference_date' => '2026-12-01'])->call('create')->assertHasFormErrors(['reference_date']);
        $page->fillForm(['reference_date' => '2026-11-02'])->call('create')->assertHasNoFormErrors();

        $note = Invoice::invoices()->sole();
        $this->assertSame(['3/2026', '2026-11-02', 'ABC1234'], [$note->reference_number, $note->reference_date->format('Y-m-d'), $note->customer['recipient_code']]);
        // On the PDF.
        $data = null;
        \Illuminate\Support\Facades\View::composer('pdf.proforma', function ($view) use (&$data) { $data ??= $view->getData(); });
        \App\Services\Gestionale\ProformaPdf::render($note);
        $html = view('pdf.proforma', $data)->render();
        $this->assertStringContainsString('Nota di credito', $html);
        $this->assertStringContainsString('3/2026 del 02-11-2026', $html);

        // Not on a fattura sanitaria.
        Livewire::test(CreateInvoice::class)->fillForm(['type' => 'health'])->assertDontSee(['Num ft. riferimento', 'Codice destinatario']);
    }

    #[Test]
    public function numbersAreUniquePerYearAndRequiredFieldsAreChecked(): void
    {
        $this->invoice(['number' => 1]);

        Livewire::test(CreateInvoice::class)
            ->fillForm(['number' => 1, 'paid' => true, 'paid_on' => null])
            ->call('create')
            ->assertHasFormErrors(['patient_id', 'number', 'paid_on']);

        // Another year starts again from 1.
        Livewire::test(CreateInvoice::class)
            ->fillForm(['issued_on' => '2027-01-02'])
            ->assertSchemaStateSet(['number' => 1]);
    }

    #[Test]
    public function centralTextTemplateAndAppointmentsReport(): void
    {
        Appointment::factory()->create(['patient_id' => $this->patient->id, 'title' => 'Terapia manuale', 'starts_at' => '2026-11-20 09:00:00', 'ends_at' => '2026-11-20 09:30:00']);

        Livewire::test(CreateInvoice::class)
            ->fillForm(['central_text' => '', 'patient_id' => $this->patient->id])
            ->callAction(TestAction::make('chooseCentralText')->schemaComponent('central_text', schema: 'form'), ['template' => 0])
            ->assertSchemaStateSet(fn (array $state) => $this->assertStringContainsString('Legge n. 190/2014', $state['central_text']) ?? [])
            ->callAction(TestAction::make('appointmentsReport')->schemaComponent('notes', schema: 'form'))
            ->assertSchemaStateSet(['notes' => "Appuntamenti:\n- 20/11/2026 10:00 Terapia manuale"]);
    }

    #[Test]
    public function withholdingTaxShowsItsFieldsAndUsesTheBase(): void
    {
        Livewire::test(CreateInvoice::class)
            ->assertDontSee('Causale Pagamento')
            ->fillForm(['patient_id' => $this->patient->id, 'contribution_included' => false])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale', 'quantity' => '2', 'discount' => '0'], $state['items'])])
            ->fillForm(['withholding_enabled' => true])
            ->assertSee(['Tipo Ritenuta', 'Causale Pagamento', 'Aliquota (%)', 'Base Imponibile (€)', 'A - Prestazioni di lavoro autonomo'])
            // Proposed base: 100 € of fees + 4 € of INPS rivalsa.
            ->assertSchemaStateSet(['withholding_base' => '104,00', 'withholding_rate' => 20])
            ->fillForm(['withholding_type' => 'RT01', 'withholding_reason' => 'A', 'withholding_base' => '100,00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = Invoice::firstOrFail();
        $this->assertSame(WithholdingType::Individuals, $invoice->withholding_type);
        $this->assertSame(WithholdingReason::A, $invoice->withholding_reason);
        $this->assertSame('100.00', $invoice->withholding_base);
        $this->assertSame('20.00', $invoice->withholding_amount);
        $this->assertSame('84.00', $invoice->net_due);

        // A required base when the withholding is on.
        Livewire::test(CreateInvoice::class)
            ->fillForm(['withholding_enabled' => true, 'withholding_base' => ''])
            ->call('create')
            ->assertHasFormErrors(['withholding_base']);
    }

    #[Test]
    public function expensesCanBeCreatedEditedAndDeleted(): void
    {
        $page = Livewire::test(Contabilita::class)
            ->set('tab', 'expenses')
            ->assertSee(['Cerca spesa...', 'Non abbiamo trovato nessuna spesa', 'Crea la tua prima spesa', 'Crea nuova spesa'])
            ->mountAction('createExpense')
            ->assertActionMounted('createExpense')
            ->assertSchemaStateSet(['vat_rate' => \App\Enums\ExpenseVatRate::Ordinary, 'spent_on' => '2026-11-26'], 'mountedActionSchema0')
            ->callAction(TestAction::make('weekAgo')->schemaComponent('spent_on', schema: 'mountedActionSchema0'))
            ->assertSchemaStateSet(['spent_on' => '2026-11-19'], 'mountedActionSchema0')
            ->setActionData(['category' => 'rent', 'description' => 'Affitto novembre', 'amount' => '650,50', 'vat_rate' => 22, 'notes' => 'Bonifico'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $expense = Expense::firstOrFail();
        $this->assertSame('650.50', $expense->amount);
        $this->assertSame('2026-11-19', $expense->spent_on->format('Y-m-d'));

        $page->assertCanSeeTableRecords([$expense])
            ->assertSee(['1 voce', '650,50 €', 'Extra: 1'])
            ->searchTable('affitto')
            ->assertCanSeeTableRecords([$expense])
            ->searchTable('software')
            ->assertCanNotSeeTableRecords([$expense])
            ->searchTable('')
            ->callTableAction('edit', $expense, ['amount' => '700'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('700.00', $expense->fresh()->amount);

        // Duplica: the same expense, dated today (the date can be changed).
        $page->mountTableAction('duplicateExpense', $expense)
            ->assertSchemaStateSet(['category' => \App\Enums\ExpenseCategory::Rent, 'description' => 'Affitto novembre', 'amount' => '700,00', 'notes' => 'Bonifico', 'spent_on' => '2026-11-26'], 'mountedActionSchema0')
            ->setTableActionData(['spent_on' => '2026-12-19', 'description' => 'Affitto dicembre'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();
        $copy = Expense::latest('id')->first();
        $this->assertNotSame($expense->id, $copy->id);
        $this->assertSame(['Affitto dicembre', '2026-12-19', '700.00', 'Bonifico'], [$copy->description, $copy->spent_on->format('Y-m-d'), $copy->amount, $copy->notes]);
        $this->assertSame('2026-11-19', $expense->fresh()->spent_on->format('Y-m-d'));
        $copy->delete();

        $page->callTableAction('delete', $expense);
        $this->assertSame(0, Expense::count());

        // Required fields.
        Livewire::test(Contabilita::class)
            ->set('tab', 'expenses')
            ->callAction('createExpense', ['category' => null, 'description' => '', 'amount' => 'abc'])
            ->assertHasActionErrors(['category', 'description', 'amount']);
    }

    #[Test]
    public function fatturePassiveAreUploadedWithTheirEncryptedPdf(): void
    {
        \Illuminate\Support\Facades\Storage::fake(\App\Models\SupplierInvoice::DISK);
        Expense::create(['category' => 'rent', 'description' => 'Affitto', 'spent_on' => '2026-11-01', 'amount' => 650, 'vat_rate' => 22]);

        $page = Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->assertDontSee('Work in progress')
            ->assertSee(['Fatture passive sono quelle che ricevi tu dai tuoi fornitori', 'Come importare le fatture elettroniche', 'Cerca fornitore o numero...', 'Non abbiamo trovato nessuna fattura passiva', 'Carica fattura passiva', 'Fatture passive: 0 - Extra: 1'])
            ->mountAction('supplierInvoicesHelp')
            ->assertActionMounted('supplierInvoicesHelp')
            ->unmountAction()
            ->mountAction('createSupplierInvoice')
            ->assertActionMounted('createSupplierInvoice')
            ->setActionData([
                'file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('Fattura commercialista.pdf', '%PDF-1.4 fattura')],
                'supplier' => 'Studio Bianchi Commercialisti', 'number' => '25/2026', 'issued_on' => '2026-11-20',
                'category' => 'other', 'amount' => '366,00', 'notes' => 'Terzo trimestre',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Fattura passiva salvata');

        // The explanation of the import (content of the "Come importare le fatture elettroniche" modal).
        $help = view('filament.gestionale.supplier-invoices-help')->render();
        foreach (['Come si usa', 'Fatture e Corrispettivi', 'Fornitore, numero, data e importo si compilano da soli.', 'Scarica XML', 'Fattura già importata', 'Cosa non fa'] as $text) {
            $this->assertStringContainsString($text, $help);
        }

        $invoice = \App\Models\SupplierInvoice::sole();
        $this->assertSame(['Studio Bianchi Commercialisti', '25/2026', '366.00', 'Fattura commercialista.pdf'], [$invoice->supplier, $invoice->number, $invoice->amount, $invoice->file_name]);
        // The PDF: encrypted on the private disk.
        $stored = \Illuminate\Support\Facades\Storage::disk(\App\Models\SupplierInvoice::DISK)->get($invoice->file_path);
        $this->assertStringStartsWith(\App\Models\SupplierInvoice::FOLDER.'/', $invoice->file_path);
        $this->assertStringNotContainsString('fattura', $stored);
        $this->assertSame('%PDF-1.4 fattura', $invoice->pdf());

        // In the list and in the "Costi" of the summary (with the expenses).
        $page->assertCanSeeTableRecords([$invoice])
            ->assertSee(['Studio Bianchi Commercialisti', 'Fattura n. 25/2026', '2 voci', '1.016,00 €', 'Fatture passive: 1 - Extra: 1'])
            ->searchTable('25/2026')->assertCanSeeTableRecords([$invoice])
            ->searchTable('rossi')->assertCanNotSeeTableRecords([$invoice])
            ->searchTable('')
            ->callTableAction('downloadPdf', $invoice)
            ->assertFileDownloaded('Fattura commercialista.pdf', '%PDF-1.4 fattura');

        // Edit: without a new PDF the old one stays; with a new one, the old one goes.
        $page->callTableAction('edit', $invoice, ['amount' => '400'])->assertHasNoTableActionErrors();
        $oldPath = $invoice->fresh()->file_path;
        $this->assertSame([$invoice->file_path, '400.00'], [$oldPath, $invoice->fresh()->amount]);
        $page->callTableAction('edit', $invoice, ['file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('Fattura corretta.pdf', '%PDF-1.4 nuova')]])
            ->assertHasNoTableActionErrors();
        $invoice->refresh();
        $this->assertSame(['Fattura corretta.pdf', '%PDF-1.4 nuova'], [$invoice->file_name, $invoice->pdf()]);
        \Illuminate\Support\Facades\Storage::disk(\App\Models\SupplierInvoice::DISK)->assertMissing($oldPath);

        // Delete: the row and the PDF.
        $page->callTableAction('delete', $invoice);
        $this->assertSame(0, \App\Models\SupplierInvoice::count());
        \Illuminate\Support\Facades\Storage::disk(\App\Models\SupplierInvoice::DISK)->assertMissing($invoice->file_path);

        // Required fields: the PDF too.
        Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->callAction('createSupplierInvoice', ['file' => null, 'supplier' => '', 'category' => null, 'amount' => 'abc'])
            ->assertHasActionErrors(['file', 'supplier', 'category', 'amount']);
        // Neither a PDF nor an electronic invoice.
        Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->callAction('createSupplierInvoice', ['file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('foto.xml', '<html>no</html>')], 'supplier' => 'X', 'category' => 'other', 'amount' => '1'])
            ->assertHasActionErrors(['file']);
        // In the nightly backup.
        $this->assertContains(storage_path('app/supplier-invoices'), config('backup.backup.source.files.include'));
    }

    #[Test]
    public function anElectronicInvoiceOfTheSdiIsImportedFromItsXmlOrP7m(): void
    {
        \Illuminate\Support\Facades\Storage::fake(\App\Models\SupplierInvoice::DISK);
        $xml = file_get_contents(base_path('tests/fixtures/fattura-pa.xml'));

        // Choosing the XML fills in the fields.
        $page = Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->mountAction('createSupplierInvoice')
            ->setActionData(['file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('IT01234567890_00001.xml', $xml)]])
            ->assertSchemaStateSet(['supplier' => 'Ortopedia Sanitaria Srl', 'number' => 'FPR 125/26', 'issued_on' => '2026-11-18', 'amount' => '134,20'], 'mountedActionSchema0')
            ->setActionData(['category' => 'medical_supplies'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Fattura passiva salvata');

        $invoice = \App\Models\SupplierInvoice::sole();
        $this->assertSame(['Ortopedia Sanitaria Srl', 'IT01234567890', 'FPR 125/26', '2026-11-18', '134.20', 'IT01234567890_00001.xml'],
            [$invoice->supplier, $invoice->supplier_vat, $invoice->number, $invoice->issued_on->format('Y-m-d'), $invoice->amount, $invoice->xml_name]);
        // The original XML (encrypted) and a readable PDF made from it.
        $this->assertSame($xml, $invoice->xml());
        $this->assertStringNotContainsString('Ortopedia', \Illuminate\Support\Facades\Storage::disk(\App\Models\SupplierInvoice::DISK)->get($invoice->xml_path));
        $this->assertStringStartsWith('%PDF', $invoice->pdf());
        $this->assertSame('fattura-ortopedia-sanitaria-srl-fpr-12526.pdf', $invoice->file_name);
        $html = view('pdf.fattura-pa', ['fattura' => \App\Support\Gestionale\FatturaPa::fromFile($xml)])->render();
        foreach (['Ortopedia Sanitaria Srl', 'IT01234567890', 'Mario Rossi', 'FPR 125/26', '18-11-2026', 'Elastico per esercizi', 'Fascia elastica', '110,00 €', '24,20 €', '134,20 €', 'IT60X0542811101000000123456', 'Il documento valido è il file XML.'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $page->assertSee(['Fattura n. FPR 125/26 · Fattura elettronica (SdI)'])
            ->callTableAction('downloadXml', $invoice)
            ->assertFileDownloaded('IT01234567890_00001.xml', $xml);

        // The same invoice again (here signed, .p7m): not saved twice.
        $p7m = $this->signed($xml);
        Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->callAction('createSupplierInvoice', ['file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('IT01234567890_00001.xml.p7m', $p7m)], 'category' => 'other'])
            ->assertNotified('Fattura già importata');
        $this->assertSame(1, \App\Models\SupplierInvoice::count());

        // A .p7m of another invoice: read like the XML.
        $p7m = $this->signed(str_replace('FPR 125/26', 'FPR 126/26', $xml));
        Livewire::test(Contabilita::class)
            ->set('tab', 'passive')
            ->callAction('createSupplierInvoice', ['file' => [\Illuminate\Http\UploadedFile::fake()->createWithContent('IT01234567890_00002.xml.p7m', $p7m)], 'category' => 'other'])
            ->assertHasNoActionErrors();
        $this->assertSame(['FPR 126/26', '134.20'], [\App\Models\SupplierInvoice::latest('id')->first()->number, \App\Models\SupplierInvoice::latest('id')->first()->amount]);
    }

    /** A FatturaPA signed like the SdI ones (CAdES, DER), with a throwaway certificate. */
    private function signed(string $xml): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'Test'], $key), null, $key, 1);
        $dir = sys_get_temp_dir().'/p7m-'.uniqid();
        mkdir($dir);
        file_put_contents("{$dir}/in.xml", $xml);
        openssl_cms_sign("{$dir}/in.xml", "{$dir}/out.p7m", $cert, $key, [], OPENSSL_CMS_BINARY, OPENSSL_ENCODING_DER);
        $p7m = file_get_contents("{$dir}/out.p7m");
        array_map('unlink', glob("{$dir}/*"));
        rmdir($dir);

        return $p7m;
    }

    #[Test]
    public function onlyPhysiotherapistsSeeTheAccounting(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(Contabilita::getUrl())->assertForbidden();
    }

    #[Test]
    public function theMenuNextToNuovaFatturaHasItsThreeItems(): void
    {
        Livewire::test(Contabilita::class)
            ->assertSee(['Nuovo proforma', 'Esporta documenti contabili', 'Impostazioni fatturazione'])
            ->assertSeeHtml('gest-accounting-more-btn')
            ->assertActionHasUrl('newProforma', InvoiceResource::getUrl('create-proforma'))
            ->callAction('exportDocuments')
            ->assertDispatched('open-modal', id: 'export-documents')
            ->callAction('invoiceSettings')
            ->assertNotified('Impostazioni fatturazione: in arrivo');
    }

    #[Test]
    public function theNewInvoiceExplainsTheDueDateAndTheBankDetails(): void
    {
        Livewire::test(CreateInvoice::class)
            ->assertSee(['Termine ultimo pagamento', 'Per i pagamenti che vengono fatti dopo la fattura come bonifico o assegno.', "Riferimenti bancarie dell'attività (se paga con bonifico)"]);
    }

    #[Test]
    public function anInvoiceHasTheMenuWithPdfSendDuplicateAndDelete(): void
    {
        Mail::fake();
        $first = $this->invoice(['number' => 1, 'total' => 50, 'paid' => true, 'paid_on' => '2026-11-10', 'customer' => ['name' => 'Rossi Mario', 'email' => 'mario@example.test']]);
        $first->items()->create(['description' => 'Terapia manuale', 'unit_price' => 48.08, 'quantity' => 1.5, 'vat_code' => 'N2.2', 'total' => 72.12]);
        $last = $this->invoice(['number' => 2, 'total' => 50]);

        $page = Livewire::test(Contabilita::class)
            ->assertTableActionVisible('openInvoicePdf', $first)
            ->assertTableActionVisible('sendInvoice', $first)
            ->assertTableActionVisible('duplicateInvoice', $first)
            ->assertTableActionHasUrl('duplicateInvoice', InvoiceResource::getUrl('create', ['duplica' => $first->id]), $first)
            // Only the last invoice of the year can be deleted.
            ->assertTableActionDisabled('deleteInvoice', $first)
            ->assertTableActionEnabled('deleteInvoice', $last);

        // "Apri PDF": the PDF of the invoice, with its name.
        $this->get(ProformaActions::invoicePdfUrl($first))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="fattura-sanitaria-1-2026-rossi-mario.pdf"');
        $this->assertSame('Fattura sanitaria', \App\Services\Gestionale\ProformaPdf::title($first));
        $this->get(ProformaActions::invoicePdfUrl($this->invoice(['kind' => 'proforma', 'number' => 1])))->assertNotFound();

        // "Invia fattura": by email with the PDF.
        $page->mountTableAction('sendInvoice', $first)
            ->assertTableActionDataSet(['email' => 'mario@example.test'])
            ->setTableActionData(['email' => 'altro@example.test'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors()
            ->assertNotified('Fattura 1/2026 inviata');
        Mail::assertSent(\App\Mail\InvoiceMail::class, fn ($mail) => $mail->hasTo('altro@example.test') && $mail->number === '1/2026' && $mail->title === 'Fattura sanitaria');
        $this->assertNotNull($first->fresh()->sent_at);
        $this->assertDatabaseHas('access_logs', ['event' => 'invoice_sent', 'subject_id' => $this->patient->id]);

        // "Duplica": "Nuova fattura" filled as the invoice, with the next number, today, not paid; nothing saved.
        Livewire::withQueryParams(['duplica' => $first->id])->test(CreateInvoice::class)
            ->assertNotified('Copia della fattura 1/2026')
            ->assertSchemaStateSet([
                'patient_id' => $this->patient->id,
                'number' => 3,
                'paid' => false,
                'paid_on' => null,
            ])
            ->tap(function ($test) {
                $this->assertSame([['service_id' => null, 'description' => 'Terapia manuale', 'unit_price' => '48,08', 'quantity' => '1,5', 'discount' => '0', 'vat_code' => 'N2.2', 'total' => null]], array_values($test->instance()->data['items']));
                // Not saved until "Crea documento".
                $this->assertSame(2, Invoice::invoices()->count());
            })
            ->call('create')
            ->assertHasNoFormErrors();
        $copy = Invoice::invoices()->where('number', 3)->firstOrFail();
        $this->assertFalse($copy->paid);
        $this->assertSame(1, $copy->items()->count());
        $this->assertSame('1.50', $copy->items()->first()->quantity);
        $copy->delete();

        // "Elimina": the last one; the others are refused.
        $page->callTableAction('deleteInvoice', $last)->assertNotified('Fattura 2/2026 eliminata');
        $this->assertModelMissing($last);
        $this->assertSame(2, Invoice::nextNumber(2026));
        // After the deletion, 1/2026 is the last: it can be deleted now.
        $this->assertTrue(auth()->user()->can('delete', $first->fresh()));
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
}
