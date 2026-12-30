<?php

namespace Tests\Feature\Gestionale;

use App\Enums\InvoiceType;
use App\Enums\PensionFund;
use App\Enums\TaxRegime;
use App\Enums\VatCode;
use App\Filament\Pages\GiornateRsa;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\RsaDay;
use App\Models\RsaFacility;
use App\Models\User;
use App\Services\Gestionale\RsaBilling;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Giornate RSA › "Fattura il mese" and "Riepilogo". */
class FatturaIlMeseRsaTest extends TestCase
{
    use RefreshDatabase;

    private RsaFacility $rsa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Carbon::setTestNow('2026-12-28 10:00:00');
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->rsa = RsaFacility::create([
            'name' => 'RSA Villa Serena', 'vat_number' => '01234567890', 'address' => 'Via Roma 1', 'postal_code' => '20900',
            'city' => 'Monza', 'province' => 'MB', 'recipient_code' => 'ABC1234', 'pec' => 'villaserena@pec.it', 'hourly_rate' => 30,
        ]);
    }

    #[Test]
    public function theSummaryShowsWhatIsBilledAndWhatIsLeftByMonth(): void
    {
        $this->day('2026-12-02', 4);
        $this->day('2026-12-09', 6);
        $this->day('2026-11-20', 3, invoiceId: $this->invoice(1)->id);

        $summary = RsaBilling::summary();
        $this->assertSame([['Dicembre 2026', 10.0, 300.0, 0.0, 300.0], ['Novembre 2026', 3.0, 90.0, 90.0, 0.0]], $summary->map(fn ($r) => [$r['label'], $r['hours'], $r['amount'], $r['billed'], $r['to_bill']])->all());

        Livewire::test(GiornateRsa::class)
            ->assertSee(['Riepilogo', 'Dicembre 2026', 'Novembre 2026', '300,00 €', '(10 ore)', 'Fattura il mese', 'Fatturato'])
            ->assertSeeHtml(e(GiornateRsa::billMonthUrl($this->rsa, 2026, 12)))
            ->assertDontSeeHtml(e(GiornateRsa::billMonthUrl($this->rsa, 2026, 11)));
    }

    #[Test]
    public function theMonthIsBilledWithOneLineOfHoursAndTheDaysBecomeBilled(): void
    {
        $first = $this->day('2026-12-02', 4);
        $second = $this->day('2026-12-09', 6.5);
        $november = $this->day('2026-11-20', 3);

        $page = Livewire::withQueryParams(['rsa' => $this->rsa->id, 'mese' => '2026-12'])->test(CreateInvoice::class)
            ->assertNotified('Fattura di Dicembre 2026 per RSA Villa Serena')
            ->assertSee(['Come compilare la fattura per una RSA', 'TD01', 'RF19 e N2.2', 'entro 12 giorni', 'Sistema Tessera Sanitaria'])
            ->assertSchemaStateSet([
                'bill_to' => 'rsa',
                'rsa_facility_id' => $this->rsa->id,
                'type' => InvoiceType::Electronic,
                'payment_method' => \App\Enums\PaymentMethod::BankTransfer,
                'tax_regime' => TaxRegime::FlatRate,
                'recipient_code' => 'ABC1234',
                'recipient_pec' => 'villaserena@pec.it',
                'stamp_enabled' => true,
                'stamp_virtual' => true,
                'withholding_enabled' => false,
                'contribution_enabled' => false,
                'central_text' => RsaBilling::STATEMENTS,
            ]);
        $this->assertSame([['service_id' => null, 'description' => 'Prestazioni professionali di fisioterapia, dicembre 2026, n. 10,5 ore.', 'unit_price' => '30,00', 'quantity' => '10,5', 'discount' => '0', 'vat_code' => 'N2.2', 'total' => null]], array_values($page->instance()->data['items']));

        // Not saved, nothing billed yet.
        $this->assertSame(0, Invoice::count());
        $this->assertNull($first->fresh()->invoice_id);

        $page->call('create')->assertHasNoFormErrors();

        $invoice = Invoice::sole();
        $this->assertNull($invoice->patient_id);
        $this->assertSame($this->rsa->id, $invoice->rsa_facility_id);
        $this->assertSame([InvoiceType::Electronic, TaxRegime::FlatRate, '315.00', '2.00', '317.00'], [$invoice->type, $invoice->tax_regime, $invoice->taxable_amount, $invoice->stamp_charged, $invoice->total]);
        $this->assertSame(['RSA Villa Serena', '01234567890', 'ABC1234', 'villaserena@pec.it', 'Monza', 'company'], [$invoice->customer['name'], $invoice->customer['vat_number'], $invoice->customer['recipient_code'], $invoice->customer['pec'], $invoice->customer['city'], $invoice->customer['person_type']]);
        $this->assertSame(VatCode::N2_2, $invoice->items->first()->vat_code);
        $this->assertStringContainsString('L. 190/2014', $invoice->central_text);

        // Billed: the two days of December, not November.
        $this->assertSame([$invoice->id, $invoice->id, null], [$first->fresh()->invoice_id, $second->fresh()->invoice_id, $november->fresh()->invoice_id]);

        // Nothing left in December.
        Livewire::withQueryParams(['rsa' => $this->rsa->id, 'mese' => '2026-12'])->test(CreateInvoice::class)
            ->assertNotified('Nessuna giornata da fatturare a RSA Villa Serena in dicembre 2026');

        // Deleting the invoice: the days are to bill again.
        $invoice->delete();
        $this->assertNull($first->fresh()->invoice_id);
    }

    #[Test]
    public function aDayPutOffIsBilledWithTheFollowingMonth(): void
    {
        $december = $this->day('2026-12-02', 4);
        $putOff = $this->day('2026-12-31', 6);
        $january = $this->day('2027-01-08', 5);
        $januaryPutOff = $this->day('2027-01-31', 2);

        // The checkbox of "Modifica giornata RSA".
        foreach ([$putOff, $januaryPutOff] as $day) {
            Livewire::test(GiornateRsa::class)
                ->filterTable('month', ['value' => null])
                ->mountTableAction('edit', $day)
                ->assertMountedActionModalSee('Fattura il mese seguente')
                ->assertTableActionDataSet(['bill_next_month' => false])
                ->setTableActionData(['starts_at' => '09:00', 'ends_at' => '13:00', 'break_minutes' => 0, 'bill_next_month' => true])
                ->callMountedTableAction()
                ->assertHasNoTableActionErrors();
            $this->assertTrue($day->fresh()->bill_next_month);
        }

        // By month of billing, across the year: 4 hours each after the edit.
        $this->assertSame([['Febbraio 2027', 4.0], ['Gennaio 2027', 9.0], ['Dicembre 2026', 4.0]], RsaBilling::summary()->map(fn ($r) => [$r['label'], $r['to_bill_hours']])->all());
        Livewire::test(GiornateRsa::class)->assertSee('No · con gennaio 2027');

        $ids = fn (int $year, int $month) => RsaBilling::unbilledDays($this->rsa, $year, $month)->pluck('id')->all();
        $this->assertSame([$december->id], $ids(2026, 12));
        $this->assertSame([$putOff->id, $january->id], $ids(2027, 1));
        $this->assertSame([$januaryPutOff->id], $ids(2027, 2));

        Livewire::withQueryParams(['rsa' => $this->rsa->id, 'mese' => '2027-01'])->test(CreateInvoice::class)
            ->call('create')->assertHasNoFormErrors();
        $invoice = Invoice::sole();
        $this->assertSame('270.00', $invoice->taxable_amount);
        $this->assertSame([null, $invoice->id, $invoice->id, null], [$december->fresh()->invoice_id, $putOff->fresh()->invoice_id, $january->fresh()->invoice_id, $januaryPutOff->fresh()->invoice_id]);

        // The checkbox off again: back to its own month.
        $januaryPutOff->fresh()->update(['bill_next_month' => false]);
        $this->assertSame([$januaryPutOff->id], $ids(2027, 1));
    }

    #[Test]
    public function theRivalsaIsAddedWhenAgreedAndTheStampOnlyOver7747(): void
    {
        $this->rsa->update(['inps_contribution' => true, 'cig' => 'Z1A2B3C4D5']);
        $this->day('2026-12-02', 2); // 60 € + 2,40 € of rivalsa: no stamp

        $data = RsaBilling::formData($this->rsa, 2026, 12);
        $this->assertSame([true, '4', PensionFund::InpsSeparate->value, false, ['CIG: Z1A2B3C4D5']], [$data['contribution_enabled'], $data['contribution_rate'], $data['pension_fund'], $data['stamp_enabled'], $data['causals']]);

        $this->day('2026-12-03', 0.6); // 78 € + 3,12 €: over 77,47 €
        $this->assertTrue(RsaBilling::formData($this->rsa, 2026, 12)['stamp_enabled']);
    }

    #[Test]
    public function aCreditNoteOfTheInvoiceMakesItsDaysToBillAgain(): void
    {
        $invoice = $this->invoice(3);
        $day = $this->day('2026-12-02', 4, invoiceId: $invoice->id);
        $other = $this->day('2026-12-03', 4, invoiceId: $this->invoice(4)->id);

        Livewire::test(CreateInvoice::class)
            ->fillForm(['bill_to' => 'rsa', 'rsa_facility_id' => $this->rsa->id, 'type' => 'credit_note'])
            ->assertSchemaStateSet(['recipient_code' => 'ABC1234'])
            ->fillForm(['reference_number' => '3/2026', 'reference_date' => '2026-12-10'])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Storno fattura 3/2026', 'unit_price' => '120', 'quantity' => '1', 'discount' => '0'], $state['items'])])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Le giornate della fattura 3/2026 tornano da fatturare');

        $this->assertNull($day->fresh()->invoice_id);
        $this->assertNotNull($other->fresh()->invoice_id);
        $this->assertSame($this->rsa->id, Invoice::where('type', 'credit_note')->sole()->rsa_facility_id);
    }

    #[Test]
    public function anInvoiceToAPatientIsUnchanged(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi']);

        Livewire::test(CreateInvoice::class)
            ->assertSchemaStateSet(['bill_to' => 'patient'])
            ->assertDontSee('Come compilare la fattura per una RSA')
            ->fillForm(['patient_id' => $patient->id])
            ->fillForm(fn (array $state) => ['items' => array_map(fn () => ['description' => 'Terapia manuale', 'unit_price' => '50', 'quantity' => '1', 'discount' => '0'], $state['items'])])
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = Invoice::sole();
        $this->assertSame([$patient->id, null, 'Rossi Mario'], [$invoice->patient_id, $invoice->rsa_facility_id, $invoice->customer['name']]);

        // An RSA chosen, without one: required.
        Livewire::test(CreateInvoice::class)->fillForm(['bill_to' => 'rsa'])->call('create')->assertHasFormErrors(['rsa_facility_id' => 'required']);
    }

    private function day(string $date, float $hours, ?int $invoiceId = null): RsaDay
    {
        return RsaDay::create(['rsa_facility_id' => $this->rsa->id, 'date' => $date, 'starts_at' => '09:00', 'ends_at' => '13:00', 'hours' => $hours, 'invoice_id' => $invoiceId]);
    }

    private function invoice(int $number): Invoice
    {
        return Invoice::create(['rsa_facility_id' => $this->rsa->id, 'type' => 'electronic', 'year' => 2026, 'number' => $number, 'issued_on' => '2026-12-01', 'payment_method' => 'bank_transfer', 'tax_regime' => 'RF19', 'customer' => ['name' => $this->rsa->name]]);
    }
}
