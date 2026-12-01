<?php

namespace Tests\Feature\Gestionale;

use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Enums\VatCode;
use App\Enums\WithholdingReason;
use App\Enums\WithholdingType;
use App\Filament\Pages\Contabilita;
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
            ->set('tab', 'unpaid_sessions')
            ->assertSee('Nessuna seduta da saldare')
            ->assertDontSee('Work in progress');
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

        // An invoice is never deleted, and has no proforma PDF.
        $invoice = $this->invoice(['number' => 1]);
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

        $page->callTableAction('delete', $expense);
        $this->assertSame(0, Expense::count());

        // Required fields.
        Livewire::test(Contabilita::class)
            ->set('tab', 'expenses')
            ->callAction('createExpense', ['category' => null, 'description' => '', 'amount' => 'abc'])
            ->assertHasActionErrors(['category', 'description', 'amount']);
    }

    #[Test]
    public function onlyPhysiotherapistsSeeTheAccounting(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(Contabilita::getUrl())->assertForbidden();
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
