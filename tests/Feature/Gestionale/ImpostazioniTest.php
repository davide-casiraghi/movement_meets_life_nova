<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Impostazioni;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\StudioSetting;
use App\Models\User;
use App\Services\Gestionale\ProformaPdf;
use App\Support\Gestionale\Studio;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImpostazioniTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
    }

    private function validStudio(array $overrides = []): array
    {
        return array_merge([
            'entity_type' => 'individual',
            'profession' => 'Fisioterapista',
            'register_number' => 'TSRM-PSTRP N°123',
            'tax_code' => 'rssmra80a01h501u',
            'vat_number' => '12345678901',
            'first_name' => 'Mario',
            'last_name' => 'Rossi',
            'sex' => 'M',
            'mobile' => '3331234567',
            'phone' => '0397654321',
            'email' => 'studio@example.test',
            'country' => 'IT',
            'street' => 'via Roma 1',
            'city' => 'Milano',
            'province' => 'mi',
            'postal_code' => '20100',
            'iban' => 'it60 x054 2811 1010 0000 0123 456',
            'tax_regime' => 'RF19',
            'pension_fund' => 'inps_separate',
            'stamp_amount' => '2',
            'stamp_enabled' => true,
            'contribution_rate' => '4',
            'contribution_enabled' => true,
            'contribution_included' => false,
        ], $overrides);
    }

    #[Test]
    public function thePracticeDataAreSavedAndUsedByInvoicesAndProformas(): void
    {
        Livewire::test(Impostazioni::class)
            ->assertSee(['Dati studio', 'Personalizzazioni', 'Generali', 'Fiscalità', 'Salva dati', 'Stai esercitando come:', 'Informazioni per raggiungere lo studio'])
            ->fillForm($this->validStudio(['directions' => "Citofono Rossi, secondo piano.\nParcheggio nel cortile."]), 'studioForm')
            ->call('saveStudio')
            ->assertHasNoFormErrors(form: 'studioForm')
            ->assertSet('studioInvalid', false);

        $data = StudioSetting::firstOrFail()->data;
        $this->assertSame('RSSMRA80A01H501U', $data['tax_code']);
        $this->assertSame('MI', $data['province']);
        $this->assertSame("Citofono Rossi, secondo piano.\nParcheggio nel cortile.", $data['directions']);

        // The landline is not required (the mobile is).
        Livewire::test(Impostazioni::class)
            ->fillForm($this->validStudio(['phone' => null]), 'studioForm')
            ->call('saveStudio')
            ->assertHasNoFormErrors(form: 'studioForm');
        $this->assertSame('IT60X0542811101000000123456', $data['iban']);
        $this->assertNull($data['company_name'] ?? null);

        $studio = Studio::config();
        $this->assertSame('Mario Rossi', $studio['practitioner']);
        $this->assertSame('via Roma 1', $studio['street']);
        $this->assertSame('12345678901', $studio['vat_number']);
        $this->assertSame('', $studio['tax_code'], 'Il codice fiscale va in fattura solo se richiesto.');

        Livewire::test(CreateInvoice::class)
            ->assertSchemaStateSet([
                'stamp_enabled' => true,
                'contribution_included' => false,
                'iban' => 'IT60X0542811101000000123456',
            ]);
    }

    #[Test]
    public function anInvalidFormSaysSoAndShowsThePartWithTheError(): void
    {
        Livewire::test(Impostazioni::class)
            ->fillForm($this->validStudio(['entity_type' => 'company', 'company_name' => null, 'tax_code' => '12345678901']), 'studioForm')
            ->set('part', 'fiscal')
            ->call('saveStudio')
            ->assertHasFormErrors(['company_name' => 'required'], 'studioForm')
            ->assertSet('studioInvalid', true)
            ->assertSet('part', 'general')
            ->assertSee('Form non valido. Ricontrolla le informazioni');

        $this->assertNull(StudioSetting::first());

        Livewire::test(Impostazioni::class)
            ->fillForm($this->validStudio(['iban' => 'non un iban']), 'studioForm')
            ->call('saveStudio')
            ->assertHasFormErrors(['iban'], 'studioForm')
            ->assertSet('part', 'fiscal');
    }

    #[Test]
    public function aCompanyNeedsTheCompanyNameButNotTheSex(): void
    {
        Livewire::test(Impostazioni::class)
            ->fillForm($this->validStudio(['entity_type' => 'company', 'company_name' => 'Studio Rossi Srl', 'tax_code' => '12345678901', 'first_name' => null, 'last_name' => null, 'sex' => null]), 'studioForm')
            ->call('saveStudio')
            ->assertHasNoFormErrors(form: 'studioForm');

        $this->assertSame('Studio Rossi Srl', Studio::config()['practitioner']);
        $this->assertNull(StudioSetting::firstOrFail()->data['sex']);
    }

    #[Test]
    public function centralTextsTitleFooterAndLogoAreCustomised(): void
    {
        Storage::fake(Studio::LOGO_DISK);

        $page = Livewire::test(Impostazioni::class)
            ->set('tab', 'custom')
            ->assertSee(['Logo studio', 'Personalizza fattura', 'Testo centrale', 'Dicitura personalizzata 1', 'Applica footer ai proforma', 'Nascondere il riepilogo del fatturato'])
            ->callAction('centralText', ['name' => 'Esente IVA', 'text' => 'Prestazione sanitaria esente IVA art. 10.', 'default' => true])
            ->assertHasNoActionErrors();

        $texts = Studio::invoice('central_texts');
        $this->assertCount(2, $texts);
        $this->assertFalse($texts[0]['default']);
        $this->assertTrue($texts[1]['default']);
        $this->assertSame('Prestazione sanitaria esente IVA art. 10.', Studio::defaultCentralText());

        $page->call('setDefaultCentralText', 0)
            ->callAction('deleteCentralText', arguments: ['index' => 1]);
        $this->assertSame(['Dicitura personalizzata 1'], array_column(Studio::invoice('central_texts'), 'name'));
        $this->assertTrue(Studio::invoice('central_texts')[0]['default']);

        $page->fillForm(['show_tax_code' => true, 'professional_title' => 'Dott.ssa', 'show_title' => true, 'footer_on_proforma' => true, 'footer_text' => 'Grazie per la fiducia.'], 'customForm')
            ->call('saveCustom')
            ->assertHasNoFormErrors(form: 'customForm')
            ->set('logo', UploadedFile::fake()->image('logo.png', 440, 150))
            ->assertHasNoErrors()
            ->call('setHideRevenueSummary', true);

        $this->assertNotNull(Studio::logoPath());
        Storage::disk(Studio::LOGO_DISK)->assertExists(Studio::logoPath());
        $this->assertStringStartsWith('data:image/png;base64,', Studio::logoDataUri());
        $this->assertSame('Dott.ssa', Studio::config()['title']);
        $this->assertTrue(Studio::hideRevenueSummary());

        $patient = Patient::factory()->create();
        $proforma = Invoice::create([
            'kind' => Invoice::KIND_PROFORMA, 'patient_id' => $patient->id, 'type' => 'health', 'year' => 2026, 'number' => 1,
            'issued_on' => '2026-12-01', 'payment_method' => 'cash', 'tax_regime' => 'RF19', 'customer' => ['name' => 'Luca Verdi'],
        ]);
        $this->assertStringStartsWith('%PDF', ProformaPdf::render($proforma));

        $old = Studio::logoPath();
        Livewire::test(Impostazioni::class)->set('tab', 'custom')->call('removeLogo');
        $this->assertNull(Studio::logoPath());
        Storage::disk(Studio::LOGO_DISK)->assertMissing($old);
    }

    #[Test]
    public function theLogoMustBeASmallImage(): void
    {
        Storage::fake(Studio::LOGO_DISK);

        Livewire::test(Impostazioni::class)
            ->set('tab', 'custom')
            ->set('logo', UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'))
            ->assertHasErrors('logo')
            ->set('logo', UploadedFile::fake()->image('big.png')->size(6000))
            ->assertHasErrors('logo');

        $this->assertNull(Studio::logoPath());
    }
}
