<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Contabilita;
use App\Models\GestionaleMember;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\StudioSetting;
use App\Models\User;
use App\Support\Gestionale\Studio;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProspettoTasseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Carbon::setTestNow('2027-03-10 10:00:00');
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);
    }

    #[Test]
    public function onlyWhatWasCollectedInTheYearCounts(): void
    {
        // Collected in 2027, though issued in 2026.
        $this->invoice(['number' => 1, 'year' => 2026, 'issued_on' => '2026-12-28', 'total' => 1000, 'paid' => true, 'paid_on' => '2027-01-08']);
        $this->invoice(['number' => 1, 'total' => 1500, 'paid' => true, 'paid_on' => '2027-02-10']);
        $this->invoice(['number' => 2, 'type' => 'credit_note', 'total' => 500, 'paid' => true, 'paid_on' => '2027-02-11']);
        // Not counted: to be collected, proforma, collected in 2026.
        $this->invoice(['number' => 3, 'total' => 700, 'paid' => false]);
        $this->invoice(['number' => 1, 'kind' => Invoice::KIND_PROFORMA, 'total' => 900, 'paid' => true, 'paid_on' => '2027-02-10']);
        $this->invoice(['number' => 2, 'year' => 2026, 'issued_on' => '2026-12-01', 'total' => 800, 'paid' => true, 'paid_on' => '2026-12-01']);

        $page = Livewire::test(Contabilita::class)->set('tab', 'taxes')
            // Without it "Parametri" and "Imposta obiettivo" would not open.
            ->assertSeeHtml('wire:partial="action-modals"')
            ->assertSee(['Stima tasse 2027', 'ancora da confermare', 'Gennaio', 'Febbraio', 'Una fattura del 2027 ancora da incassare', '700,00 €', '30 giugno 2028'])
            // 2000 x 78% = 1560; INPS 26.07% = 406.69; tax 5% = 78.
            ->assertSee(['1.560,00 €', '406,69 €', '78,00 €', '484,69 €']);

        $this->assertSame(2000.0, $page->instance()->getTaxes()['invoiced']);
        $this->assertSame(['Gennaio', 'Febbraio'], array_column($page->instance()->getTaxes()['months'], 'label'));
    }

    #[Test]
    public function theParametersAreSavedByYearAndTheRatesCarryOver(): void
    {
        $page = Livewire::test(Contabilita::class)->set('tab', 'taxes')
            ->callAction('taxParameters', [
                'coefficient' => '78', 'substitute_rate' => '15', 'inps_rate' => '26,07', 'first_year' => true,
                'other_revenue' => '10000,00', 'contributions_paid' => '0', 'inps_advances' => '0', 'tax_advances' => '0',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('Parametri salvati')
            ->assertDontSee('ancora da confermare')
            ->assertSee(['2.033,46 €', '1.170,00 €']);

        // They are not the data of the practice: the defaults of config stay.
        $this->assertFalse(Studio::isSaved());

        $next = $page->set('year', 2028)->instance()->getTaxes();
        $this->assertFalse($next['saved']);
        $this->assertSame(15.0, $next['parameters']['substitute_rate']);
        $this->assertSame(0.0, $next['parameters']['other_revenue']);
        $this->assertSame(0.0, $next['parameters']['first_year']);
        $this->assertFalse($next['capKnown']);
    }

    #[Test]
    public function theAdvancesCannotExceedTheContributionsPaid(): void
    {
        Livewire::test(Contabilita::class)->set('tab', 'taxes')
            ->callAction('taxParameters', ['contributions_paid' => '100', 'inps_advances' => '200'])
            ->assertHasActionErrors(['inps_advances']);

        $this->assertSame([], Studio::get('taxes', []));
    }

    #[Test]
    public function theGoalShowsRevenueAndHoursAtBothRates(): void
    {
        Livewire::test(Contabilita::class)->set('tab', 'taxes')
            ->assertSee('Indica spese, risparmio e compenso orario')
            ->callAction('taxPlan', [
                'fixed' => '1500', 'variable' => '400', 'savings' => '100', 'holidays' => '0', 'business' => '0', 'hourly_rate' => '40', 'weeks' => 46,
            ])
            ->assertHasNoActionErrors()
            // 24000 / (1 - 0.78 x (0.2607 + 0.05 x 0.7393)) = 31257; at 15% 33797.
            ->assertSee(['24.000,00 €', '31.257', '2.604', '33.79', 'Ore al mese', 'Ore a settimana']);

        $this->assertFalse(Studio::isSaved());
    }

    #[Test]
    public function theAccountantDoesNotSeeTheGoal(): void
    {
        StudioSetting::create(['data' => ['tax_plan' => ['fixed' => 1234]]]);
        $accountant = User::factory()->create();
        GestionaleMember::create(['user_id' => $accountant->id, 'role' => GestionaleMember::ACCOUNTANT, 'first_name' => 'Anna', 'last_name' => 'Conti', 'color' => '#4CAF50', 'active' => true, 'accepted_at' => now()]);
        $this->actingAs($accountant->refresh());

        $page = Livewire::test(Contabilita::class)->set('tab', 'taxes')
            ->assertSee('Stima tasse 2027')
            ->assertDontSee('Il tuo obiettivo');

        $page->call('getTaxPlan')->assertForbidden();
    }

    #[Test]
    public function otherRegimesAreNotEstimated(): void
    {
        StudioSetting::create(['data' => ['tax_regime' => 'RF01']]);

        Livewire::test(Contabilita::class)->set('tab', 'taxes')
            ->assertSee('solo per il regime forfettario')
            ->assertDontSee('Stima tasse');
    }

    #[Test]
    public function anInvoiceCanBeMarkedAsCollectedLaterAndBack(): void
    {
        $invoice = $this->invoice(['number' => 1, 'total' => 700, 'paid' => false]);

        $page = Livewire::test(Contabilita::class)
            ->assertTableActionVisible('markCollected', $invoice)
            ->assertTableActionHidden('markToCollect', $invoice)
            // Not in the future.
            ->callTableAction('markCollected', $invoice, ['paid_on' => '2027-03-11'])
            ->assertHasTableActionErrors(['paid_on']);
        $this->assertFalse($invoice->refresh()->paid);

        $page->setTableActionData(['paid_on' => '2027-03-05'])->callMountedTableAction()
            ->assertHasNoTableActionErrors()
            ->assertNotified('Fattura 1/2027 segnata come incassata')
            ->assertTableActionHidden('markCollected', $invoice);
        $this->assertSame('2027-03-05', $invoice->refresh()->paid_on->format('Y-m-d'));
        $this->assertSame([['label' => 'Marzo', 'revenue' => 700.0]], array_map(
            fn (array $month) => ['label' => $month['label'], 'revenue' => $month['revenue']],
            $page->instance()->getTaxes()['months'],
        ));

        $page->callTableAction('markToCollect', $invoice);
        $this->assertFalse($invoice->refresh()->paid);
        $this->assertNull($invoice->paid_on);
        $this->assertSame(0.0, (float) $page->instance()->getTaxes()['invoiced']);
    }

    private function invoice(array $attributes): Invoice
    {
        return Invoice::create([
            'patient_id' => Patient::factory()->create()->id,
            'type' => 'health',
            'year' => 2027,
            'issued_on' => '2027-02-10',
            'payment_method' => 'cash',
            'tax_regime' => 'RF19',
            'customer' => ['name' => 'Rossi Mario'],
            ...$attributes,
        ]);
    }
}
