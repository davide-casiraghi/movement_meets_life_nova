<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\RsaFacilities\Pages\CreateRsaFacility;
use App\Filament\Resources\RsaFacilities\Pages\EditRsaFacility;
use App\Filament\Resources\RsaFacilities\Pages\ListRsaFacilities;
use App\Filament\Resources\RsaFacilities\RsaFacilityResource;
use App\Models\RsaFacility;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Clienti › Anagrafica RSA. */
class AnagraficaRsaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);
    }

    #[Test]
    public function clientiHasTheTabsPazientiAndAnagraficaRsa(): void
    {
        Filament::bootCurrentPanel(); // the render hooks of the panel
        Livewire::test(ListPatients::class)
            ->assertSee(['Clienti', 'Pazienti', 'Anagrafica RSA', 'Aggiungi paziente'])
            ->assertSeeHtml(RsaFacilityResource::getUrl('index'));

        Livewire::test(ListRsaFacilities::class)
            ->assertSee(['Clienti', 'Pazienti', 'Anagrafica RSA', 'Aggiungi RSA', 'Nessuna RSA'])
            ->assertSeeHtml(PatientResource::getUrl('index'));

        // The tab of the page is the highlighted one, also after an update of the page.
        Livewire::test(ListRsaFacilities::class)->call('$refresh')->assertSeeHtml('gest-tab gest-tab-active">Anagrafica RSA');
        Livewire::test(ListPatients::class)->call('$refresh')->assertSeeHtml('gest-tab gest-tab-active">Pazienti');
    }

    #[Test]
    public function anRsaIsCreatedWithWhatItsInvoiceNeeds(): void
    {
        Livewire::test(CreateRsaFacility::class)
            ->assertSee(['Dati RSA', 'Fatturazione elettronica', 'Tariffa e fattura', 'Tariffa oraria', 'Ore di una giornata intera', 'Ore di una mezza giornata', 'Pausa predefinita', 'Addebita la rivalsa INPS 4%'])
            ->assertSee(['ne basta uno, quindi chiedi alla RSA quale usa.', 'Non inserire nomi o dati dei pazienti.', 'concordala prima con la RSA'])
            ->assertSchemaStateSet(['client_type' => 'private', 'invoice_description' => RsaFacility::DEFAULT_DESCRIPTION, 'is_active' => true, 'default_break_minutes' => 60])
            ->assertDontSee('Codice Identificativo di Gara')
            ->fillForm([
                'name' => 'RSA Villa Serena',
                'vat_number' => '01234567890',
                'address' => 'Via Roma 1',
                'postal_code' => '20900',
                'city' => 'Monza',
                'province' => 'mb',
                'recipient_code' => 'abc1234',
                'hourly_rate' => '30',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rsa = RsaFacility::sole();
        $this->assertSame(['ABC1234', 'MB', '30.00', null], [$rsa->recipient_code, $rsa->province, $rsa->hourly_rate, $rsa->full_day_hours]);
        $this->assertSame('Via Roma 1, 20900 Monza (MB)', $rsa->fullAddress());
        $this->assertSame('Prestazioni professionali di fisioterapia, dicembre 2026, n. 40 ore.', $rsa->invoiceDescription(2026, 12, 40));
        $this->assertSame('Prestazioni professionali di fisioterapia, marzo 2026, n. 12,5 ore.', $rsa->invoiceDescription(2026, 3, 12.5));

        Livewire::test(ListRsaFacilities::class)
            ->assertCanSeeTableRecords([$rsa])
            ->assertSee(['RSA Villa Serena', 'Via Roma 1, 20900 Monza (MB)', 'ABC1234', '30,00 €', 'Attiva']);
    }

    #[Test]
    public function theRecipientIsCheckedAsTheSdiWantsIt(): void
    {
        $page = Livewire::test(CreateRsaFacility::class)
            ->fillForm(['name' => 'ASL', 'address' => 'Via Po 2', 'postal_code' => '20100', 'city' => 'Milano', 'province' => 'MI', 'hourly_rate' => '25']);

        // 7 characters for a private one, 6 for the PA.
        $page->fillForm(['recipient_code' => 'ABC12'])->call('create')->assertHasFormErrors(['recipient_code']);
        // 0000000: the PEC is needed.
        $page->fillForm(['recipient_code' => '0000000'])->call('create')->assertHasFormErrors(['pec' => 'required']);
        $page->fillForm(['client_type' => 'public_administration', 'recipient_code' => 'ABC1234'])
            ->assertSee('CIG')
            ->call('create')->assertHasFormErrors(['recipient_code']);
        $page->fillForm(['recipient_code' => 'UFAB12', 'cig' => 'z1a2b3c4d5'])->call('create')->assertHasNoFormErrors();

        $this->assertSame(['public_administration', 'UFAB12', 'Z1A2B3C4D5'], array_values(RsaFacility::sole()->only(['client_type', 'recipient_code', 'cig'])));
    }

    #[Test]
    public function anRsaCanBeChangedAndDeleted(): void
    {
        $rsa = RsaFacility::create(['name' => 'RSA Il Faro', 'address' => 'Via Mare 3', 'postal_code' => '16100', 'city' => 'Genova', 'province' => 'GE', 'recipient_code' => 'XYZ9876', 'hourly_rate' => 28]);

        Livewire::test(EditRsaFacility::class, ['record' => $rsa->id])
            ->assertSee('RSA Il Faro')
            ->fillForm(['hourly_rate' => '32.5', 'full_day_hours' => '8', 'half_day_hours' => '4', 'inps_contribution' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['32.50', '8.00', '4.00', true], [$rsa->fresh()->hourly_rate, $rsa->fresh()->full_day_hours, $rsa->fresh()->half_day_hours, $rsa->fresh()->inps_contribution]);

        Livewire::test(ListRsaFacilities::class)->callTableAction('delete', $rsa);
        $this->assertModelMissing($rsa);
    }

    #[Test]
    public function onlyWhoSeesTheAccountingSeesTheRsa(): void
    {
        $collaborator = User::factory()->create();
        $this->assertFalse($collaborator->canAccessAccounting());
        $this->actingAs($collaborator);

        $this->assertFalse(RsaFacilityResource::canViewAny());
        $this->assertStringNotContainsString('Anagrafica RSA', view('filament.gestionale.clients-tabs', ['rsa' => false])->render());
    }
}
