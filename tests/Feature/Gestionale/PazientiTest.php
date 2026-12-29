<?php

namespace Tests\Feature\Gestionale;

use App\Enums\PersonType;
use App\Enums\RepresentativeRole;
use App\Enums\Sex;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Pages\PatientScaleEditor;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Models\Scales\RolandMorrisResult;
use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\Patient;
use App\Models\PatientRepresentative;
use App\Models\User;
use App\Support\CodiceFiscale;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PazientiTest extends TestCase
{
    use RefreshDatabase;

    private const REQUIRED = [
        'first_name' => 'Mario',
        'last_name' => 'Rossi',
        'sex' => 'M',
        'fiscal_code' => 'rssmra80a01h501u',
        'address' => 'Via Roma 10',
        'city' => 'Roma',
        'province' => 'rm',
        'postal_code' => '00100',
    ];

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
    public function theDirectionsToTheStudioAreSentAsTheContactPreferenceSays(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'mobile' => '333 1234567', 'email' => 'mario@example.test', 'birth_date' => '1980-01-01', 'contact_preference' => 'email']);

        $page = Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee('Invia info per raggiungermi');

        // Nothing to send before the text is written in Impostazioni.
        $page->call('sendStudioDirections', 'email')->assertReturned(null)
            ->assertNotified('Scrivi prima le informazioni in Impostazioni › Dati studio › Domicilio');
        \Illuminate\Support\Facades\Mail::assertNothingSent();

        \App\Models\StudioSetting::query()->create(['data' => ['street' => 'Via Verdi 3', 'city' => 'Casatenovo', 'province' => 'LC', 'postal_code' => '23880', 'directions' => "Citofono Rossi.\nParcheggio nel cortile."]]);

        // The channel follows the preference: WhatsApp for "Chiamata", "Tutte" or none when the mobile is valid.
        $this->assertSame('email', ViewPatient::directionsChannel($patient, 'email'));
        $this->assertSame('whatsapp', ViewPatient::directionsChannel($patient, 'whatsapp'));
        $this->assertSame('whatsapp', ViewPatient::directionsChannel($patient, 'phone'));
        $this->assertSame('whatsapp', ViewPatient::directionsChannel($patient, null));
        $this->assertSame('email', ViewPatient::directionsChannel(Patient::factory()->create(['mobile' => null, 'birth_date' => '1980-01-01']), 'any'));

        $page->call('sendStudioDirections', 'email')->assertReturned('')->assertNotified('Informazioni inviate per email a mario@example.test');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TreatmentNoteMail::class, fn ($mail) => $mail->hasTo('mario@example.test')
            && $mail->customSubject === 'Come raggiungere lo studio'
            && str_contains($mail->body, 'Gentile Mario')
            && str_contains($mail->body, 'corso Vercelli 4, Torino')
            && ! str_contains($mail->body, 'Via Verdi 3') // only on invoices and forms
            && str_contains($mail->body, "Citofono Rossi.\nParcheggio nel cortile."));

        $url = $page->instance()->sendStudioDirections('whatsapp');
        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $this->assertStringContainsString(rawurlencode('Parcheggio nel cortile.'), $url);
        $this->assertSame(2, AccessLog::where('event', 'directions_sent')->where('subject_id', $patient->id)->count());

        $patient->update(['email' => null]);
        $page->call('sendStudioDirections', 'email')->assertReturned(null)->assertNotified('Il paziente non ha un indirizzo email');
    }

    #[Test]
    public function fiscalCodeCheckCharacterIsVerified(): void
    {
        $this->assertTrue(CodiceFiscale::isValidIndividual('RSSMRA80A01H501U'));
        $this->assertTrue(CodiceFiscale::isValidIndividual(' rssmra80a01h501u '));
        $this->assertFalse(CodiceFiscale::isValidIndividual('RSSMRA80A01H501X'));
        $this->assertFalse(CodiceFiscale::isValidIndividual('RSSMRA80A01H501'));
        $this->assertTrue(CodiceFiscale::isValidCompany('12345678901'));
        $this->assertFalse(CodiceFiscale::isValidCompany('1234567890'));
    }

    #[Test]
    public function itCreatesAPatientWithALegalRepresentative(): void
    {
        Livewire::test(CreatePatient::class)
            ->assertSee(['Nuovo paziente', 'Raccogli tutte le informazioni principali del paziente.', 'Generali', 'Contatti', 'Domicilio', 'Dati sanitari', 'Rappresentanti legali', 'Nessun rappresentante legale'])
            ->assertDontSee(['Anamnesi e privacy', 'Motivo della visita', 'Informativa privacy firmata il'])
            ->assertSchemaStateSet(['person_type' => PersonType::Individual, 'nationality' => 'IT', 'address_country' => 'IT', 'ts_transmission' => true])
            ->fillForm([
                ...self::REQUIRED,
                'birth_date' => '2015-03-01',
                'birth_city' => 'Roma',
                'birth_province' => 'rm',
                'mobile' => '+39 330 1234411',
                'email' => 'mario@example.test',
                'notes' => 'Preferisce il mattino',
                'id_card_number' => 'ca1234567',
                'health_card_number' => '80380000000000000000',
                'ts_transmission' => '0',
            ])
            ->callAction(
                TestAction::make('addRepresentative')->schemaComponent('representatives-section', schema: 'form'),
                [
                    'role' => RepresentativeRole::Parent->value,
                    'first_name' => 'Anna',
                    'last_name' => 'Bianchi',
                    'fiscal_code' => 'bnchnn85c41h501x',
                    'mobile' => '+39 333 1234567',
                    'document_type' => 'identity_card',
                    'document_number' => 'CA12345AB',
                    'document_issued_at' => '2020-01-10',
                    'document_expires_at' => '2030-01-10',
                ],
            )
            ->assertHasNoActionErrors()
            ->assertSee('Genitore · Anna Bianchi')
            ->assertDontSee('Nessun rappresentante legale')
            ->call('create')
            ->assertHasNoFormErrors();

        $patient = Patient::firstOrFail();
        $this->assertSame('RSSMRA80A01H501U', $patient->fiscal_code);
        $this->assertSame('RM', $patient->province);
        $this->assertSame(Sex::Male, $patient->sex);
        $this->assertSame('CA1234567', $patient->id_card_number);
        $this->assertFalse($patient->ts_transmission);
        $this->assertSame('Preferisce il mattino', $patient->notes);

        $representative = $patient->representatives()->firstOrFail();
        $this->assertSame(RepresentativeRole::Parent, $representative->role);
        $this->assertSame('BNCHNN85C41H501X', $representative->fiscal_code);
        $this->assertSame('CA12345AB', $representative->document_number);
        $this->assertSame('2030-01-10', $representative->document_expires_at->format('Y-m-d'));

        // Encrypted at rest.
        $raw = DB::table('patients')->where('id', $patient->id)->first();
        $this->assertStringNotContainsString('RSSMRA', $raw->fiscal_code);
        $this->assertStringNotContainsString('Via Roma', $raw->address);
        $this->assertStringNotContainsString('CA12345AB', DB::table('patient_representatives')->value('document_number'));
    }

    #[Test]
    public function requiredFieldsAndFormatsAreChecked(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm(['fiscal_code' => 'RSSMRA80A01H501X', 'postal_code' => '123', 'province' => 'Roma', 'health_card_number' => '123', 'vat_number' => '123'])
            ->call('create')
            // Address and city are optional; what is written is checked (codice fiscale, CAP, provincia…).
            ->assertHasFormErrors(['first_name', 'last_name', 'sex', 'fiscal_code', 'province', 'postal_code', 'health_card_number', 'vat_number'])
            ->assertHasNoFormErrors(['address', 'city']);

        // Only tipologia, nome e cognome, sesso and nazionalità: the rest is completed later.
        Livewire::test(CreatePatient::class)
            ->fillForm(['person_type' => 'individual', 'first_name' => 'Anna', 'last_name' => 'Neri', 'sex' => 'F', 'nationality' => 'IT'])
            ->call('create')
            ->assertHasNoFormErrors();
        $anna = Patient::where('last_name', 'Neri')->sole();
        $this->assertNull($anna->fiscal_code);
        $this->assertNull($anna->address);
        $this->assertSame('IT', $anna->address_country);

        // Abroad: no province, free postal code; a foreign fiscal code is not checked.
        Livewire::test(CreatePatient::class)
            ->fillForm([...self::REQUIRED, 'nationality' => 'DE', 'fiscal_code' => 'DE123456', 'address_country' => 'DE', 'province' => null, 'postal_code' => '10115'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    #[Test]
    public function sexCanBeOther(): void
    {
        Livewire::test(CreatePatient::class)
            ->assertSee('Altro')
            ->fillForm([...self::REQUIRED, 'sex' => 'X'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(Sex::Other, Patient::firstOrFail()->sex);
    }

    #[Test]
    public function aCompanyNeedsOnlyItsNameAndAnElevenDigitFiscalCode(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm(['person_type' => 'company'])
            ->assertSee('Ragione sociale')
            ->fillForm([...self::REQUIRED, 'person_type' => 'company', 'first_name' => null, 'sex' => null, 'last_name' => 'Polisportiva Rossi ASD', 'fiscal_code' => '12345678901'])
            ->call('create')
            ->assertHasNoFormErrors();

        $company = Patient::firstOrFail();
        $this->assertSame(PersonType::Company, $company->person_type);
        $this->assertSame('Polisportiva Rossi ASD', $company->full_name);
    }

    #[Test]
    public function editingKeepsTheEncryptedFieldsAndUpdatesRepresentatives(): void
    {
        $patient = Patient::factory()->create(['allergies' => 'Lattice', 'notes' => 'Nota riservata']);
        $representative = $patient->representatives()->create([
            'role' => 'guardian', 'first_name' => 'Luca', 'last_name' => 'Verdi',
            'fiscal_code' => 'VRDLCU70A01H501X', 'document_number' => 'AB123',
        ]);

        Livewire::test(EditPatient::class, ['record' => $patient->getRouteKey()])
            // The encrypted fields of the form are loaded (they are hidden from toArray()); the clinical
            // ones of the old "Anamnesi e privacy" are not in the form and do not reach the page.
            ->assertSchemaStateSet(['notes' => 'Nota riservata', 'fiscal_code' => 'RSSMRA80A01H501U'])
            ->assertDontSee(['Anamnesi e privacy', 'Lattice'])
            ->assertSee('Tutore · Luca Verdi')
            ->callAction(
                TestAction::make('editRepresentative')
                    ->schemaComponent('representatives-section.representatives', schema: 'form')
                    ->arguments(['item' => "record-{$representative->id}"]),
                ['mobile' => '+39 320 0000000'],
            )
            ->assertHasNoActionErrors()
            ->fillForm(['city' => 'Milano', 'province' => 'MI', 'postal_code' => '20100'])
            ->call('save')
            ->assertHasNoFormErrors();

        $patient->refresh();
        $this->assertSame('Lattice', $patient->allergies);
        $this->assertSame('Nota riservata', $patient->notes);
        $this->assertSame('Milano', $patient->city);

        $representative->refresh();
        $this->assertSame('+39 320 0000000', $representative->mobile);
        $this->assertSame('VRDLCU70A01H501X', $representative->fiscal_code);
        $this->assertSame('AB123', $representative->document_number);
        $this->assertTrue(AccessLog::where('subject_type', PatientRepresentative::class)->where('event', 'updated')->exists());

        // Removing the last representative.
        Livewire::test(EditPatient::class, ['record' => $patient->getRouteKey()])
            ->callAction(
                TestAction::make('delete')
                    ->schemaComponent('representatives-section.representatives', schema: 'form')
                    ->arguments(['item' => "record-{$representative->id}"]),
            )
            ->assertSee('Nessun rappresentante legale')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $patient->representatives()->count());
    }

    #[Test]
    public function theListShowsActiveAndArchivedPatients(): void
    {
        $active = Patient::factory()->create(['last_name' => 'Attivo', 'mobile' => '3201112233', 'ts_transmission' => true]);
        $archived = Patient::factory()->create(['last_name' => 'Archiviato', 'ts_transmission' => false]);
        $archived->delete();

        Livewire::test(ListPatients::class)
            ->assertSee(['#1 Totale pazienti', 'Aggiungi paziente', 'Cerca paziente...', 'RSSMRA80A01H501U', 'Cell:'])
            ->assertCanSeeTableRecords([$active, $archived])
            ->set('status', 'active')
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$archived])
            ->set('status', 'archived')
            ->assertCanSeeTableRecords([$archived])
            ->assertCanNotSeeTableRecords([$active])
            ->set('status', 'all')
            ->searchTable('3201112233')
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$archived]);

        Livewire::test(ListPatients::class)
            ->filterTable('ts_transmission', false)
            ->assertCanSeeTableRecords([$archived])
            ->assertCanNotSeeTableRecords([$active]);
    }

    #[Test]
    public function thePatientPageShowsTheRegistryAndIsLogged(): void
    {
        $patient = Patient::factory()->create(['last_name' => 'Rossi', 'first_name' => 'Mario', 'health_card_number' => '80380000000000000001', 'mobile' => '333 123 4567']);
        $patient->representatives()->create(['role' => 'parent', 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'fiscal_code' => 'X1']);

        // "Generali" is the form, filled in: no "Modifica" to press.
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Rossi Mario', 'Aggiorna dati paziente', 'Elimina paziente', 'Torna ai pazienti'])
            ->assertSet('data.health_card_number', '80380000000000000001')
            ->assertSet('data.nationality', 'IT')
            ->assertActionDoesNotExist('edit')
            // The WhatsApp icon next to the mobile.
            ->assertSeeHtml('<a href="https://wa.me/393331234567" target="_blank"');
        $this->assertSame(['Anna'], collect(Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])->get('data.representatives'))->pluck('first_name')->values()->all());

        $this->assertTrue(AccessLog::where('subject_type', Patient::class)->where('event', 'viewed')->exists());
    }

    #[Test]
    public function generaliIsEditedInPlaceAndKeepsTheClinicalData(): void
    {
        $patient = Patient::factory()->create(['last_name' => 'Rossi', 'first_name' => 'Mario', 'allergies' => 'Lattice', 'nationality' => 'IT', 'fiscal_code' => 'RSSMRA80A01H501U']);
        $patient->representatives()->create(['role' => 'parent', 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'fiscal_code' => 'X1']);

        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->set('data.mobile', '333 999 8888')
            ->set('data.city', 'Lecco')
            ->call('savePatient')
            ->assertHasNoErrors()
            ->assertNotified('Dati paziente aggiornati')
            ->assertSet('data.mobile', '333 999 8888');

        $patient->refresh();
        $this->assertSame(['333 999 8888', 'Lecco', 'Lattice', 1], [$patient->mobile, $patient->city, $patient->allergies, $patient->representatives()->count()]);

        // Required fields are checked as in the edit page.
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->set('data.last_name', '')
            ->call('savePatient')
            ->assertHasErrors(['data.last_name']);
        $this->assertSame('Rossi', $patient->fresh()->last_name);
    }

    #[Test]
    public function thePatientPageHasTabsAndTheUnfinishedOnesAreUnderConstruction(): void
    {
        $patient = Patient::factory()->create(['last_name' => 'Rossi', 'first_name' => 'Mario', 'allergies' => 'Lattice']);

        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSet('tab', 'generali')
            ->assertSee(['Generali', 'Valutazioni', 'Diario Trattamenti', 'Allegati', 'Appuntamenti', 'Fatture', 'Consensi', 'Dati sanitari'])
            // No "Anamnesi e privacy" in "Generali": its data does not even reach the page.
            ->assertDontSee(['Anamnesi e privacy', 'Lattice'])
            ->assertSet('data.allergies', null)
            ->assertDontSee('Under construction')
            ->set('tab', 'allegati')
            ->assertSee('Clicca per caricare un allegato')
            ->assertDontSee(['Under construction', 'Dati sanitari'])
            ->set('tab', 'qualcosa')
            ->assertSet('tab', 'generali')
            ->assertSee('Dati sanitari');

        Livewire::withQueryParams(['tab' => 'allegati'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee('Clicca per caricare un allegato');
    }

    #[Test]
    public function everyTabHasTheHeaderAndTheInvoicesTabListsThePatientsDocuments(): void
    {
        $patient = Patient::factory()->create([
            'last_name' => 'Bianchi', 'first_name' => 'Luca', 'birth_date' => '1979-04-10',
            'fiscal_code' => null, 'vat_number' => null, 'address' => 'Via Roma 1', 'postal_code' => '10100', 'city' => 'Torino',
            'mobile' => '333 7654321', 'email' => 'luca@example.test',
        ]);
        $this->travelTo('2026-12-02 10:00');

        foreach (array_keys(ViewPatient::TABS) as $tab) {
            Livewire::withQueryParams(['tab' => $tab])
                ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
                ->assertSee(['Paziente', 'In carico', '0 etichette', 'Bianchi Luca', '10-04-1979 - 47 anni', 'Crea Fattura', 'Indietro'])
                ->assertSeeHtml('data-tip="Consensi obbligatori mancanti'."\n".'Per la fattura mancano: codice fiscale"')
                ->assertActionVisible('createInvoice')
                ->assertActionExists('createProforma')
                ->assertActionExists('generateForms')
                ->assertActionExists('deletePatient');
        }

        // With the required consents and the invoice data the warning goes away.
        foreach (\App\Models\ConsentType::where('is_active', true)->where('is_required', true)->get() as $type) {
            \App\Models\PatientConsent::create(['patient_id' => $patient->id, 'consent_type_id' => $type->id, 'granted_at' => now()]);
        }
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSeeHtml('data-tip="Per la fattura mancano: codice fiscale"')
            ->assertDontSee('Consensi obbligatori mancanti');
        $patient->update(['fiscal_code' => 'BNCLCU79D10L219X']);
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertDontSeeHtml('gest-patient-warning');

        // Under the name: the date of birth with the age, then mobile and email.
        $heading = Livewire::withQueryParams(['tab' => 'valutazioni'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()])->instance()->getSubheading()->toHtml();
        $this->assertMatchesRegularExpression('/10-04-1979 - 47 anni.*333 7654321.*luca@example\.test/s', $heading);

        // Prefilled links.
        $page = Livewire::withQueryParams(['tab' => 'fatture'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);
        $page->assertActionHasUrl('createInvoice', \App\Filament\Resources\Invoices\InvoiceResource::getUrl('create', ['patient' => $patient->id]))
            ->assertActionHasUrl('createProforma', \App\Filament\Resources\Invoices\InvoiceResource::getUrl('create-proforma', ['patient' => $patient->id]));

        Livewire::withQueryParams(['patient' => $patient->id])->test(\App\Filament\Resources\Invoices\Pages\CreateInvoice::class)
            ->assertSchemaStateSet(['patient_id' => $patient->id]);
        Livewire::withQueryParams(['patient' => $patient->id])->test(\App\Filament\Resources\Invoices\Pages\CreateProforma::class)
            ->assertSchemaStateSet(['patient_id' => $patient->id]);
        Livewire::withQueryParams(['patient' => $patient->id])->test(\App\Filament\Pages\Modulistica::class)
            ->mountAction('generate', ['forms' => ['lib:privacy']])
            ->assertActionDataSet(['patient_id' => $patient->id, 'signer' => 'patient']);

        // No documents yet.
        $page->assertSee(['Lista fatture', 'Il cliente non ha ancora nessuna fattura registrata', 'Crea la prima fattura']);

        // Its own documents only.
        \App\Models\Invoice::create(['type' => 'health', 'payment_method' => 'cash', 'tax_regime' => 'RF19', 'customer' => ['name' => 'Bianchi Luca'], 'patient_id' => $patient->id, 'number' => 7, 'year' => 2026, 'issued_on' => '2026-11-20', 'total' => 50, 'paid' => true]);
        \App\Models\Invoice::create(['type' => 'health', 'payment_method' => 'cash', 'tax_regime' => 'RF19', 'customer' => ['name' => 'Bianchi Luca'], 'patient_id' => $patient->id, 'kind' => \App\Models\Invoice::KIND_PROFORMA, 'number' => 3, 'year' => 2026, 'issued_on' => '2026-11-25', 'total' => 80]);
        \App\Models\Invoice::create(['type' => 'health', 'payment_method' => 'cash', 'tax_regime' => 'RF19', 'customer' => ['name' => 'Bianchi Luca'], 'patient_id' => Patient::factory()->create()->id, 'number' => 9, 'year' => 2026, 'issued_on' => '2026-11-21', 'total' => 999]);

        Livewire::withQueryParams(['tab' => 'fatture'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSeeInOrder(['3/2026', 'Proforma', 'Non accettato', '80,00', '7/2026', 'Fattura', 'Pagata', '50,00'])
            ->assertSee('Apri PDF')
            ->assertDontSee(['999,00', 'Il cliente non ha ancora']);

        // "Elimina paziente" archives it (it can be restored).
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->callAction('archivePatient', arguments: ['delete' => true])
            ->assertNotified('Paziente archiviato');
        $this->assertSoftDeleted($patient);

        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee('Archiviato')
            ->callAction('restorePatient')
            ->assertNotified('Paziente di nuovo in carico');
        $this->assertNotSoftDeleted($patient);
    }

    #[Test]
    public function consentsAreGrantedAndRevokedFromThePatientPage(): void
    {
        $patient = Patient::factory()->create();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $informed = ConsentType::where('key', 'informed_consent')->firstOrFail();
        ConsentType::where('key', 'marketing')->update(['is_active' => false]);

        $page = Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey(), 'tab' => 'consensi'])
            ->set('tab', 'consensi')
            ->assertSee(['Consensi obbligatori mancanti', 'Informativa privacy, Consenso informato', 'Obbligatorio', 'Firma elettronica', 'Firma il primo documento'])
            ->assertDontSee('Consenso Marketing')
            ->callAction('grantConsent', arguments: ['type' => $privacy->id])
            ->assertNotified('Informativa privacy: consenso concesso');

        $this->assertTrue($patient->consents()->firstOrFail()->isGranted());
        $this->assertDatabaseHas('access_logs', ['event' => 'consent_granted', 'subject_id' => $patient->id]);

        $page->callAction('grantConsent', arguments: ['type' => $informed->id])
            ->assertDontSee('Consensi obbligatori mancanti')
            ->callAction('revokeConsent', arguments: ['type' => $informed->id])
            ->assertNotified('Consenso informato: consenso revocato')
            ->assertSee(['Consensi obbligatori mancanti', 'Revocato']);

        $revoked = $patient->consents()->where('consent_type_id', $informed->id)->firstOrFail();
        $this->assertTrue($revoked->isRevoked());
        $this->assertFalse($revoked->isGranted());
        $this->assertDatabaseHas('access_logs', ['event' => 'consent_revoked', 'subject_id' => $patient->id]);
    }

    #[Test]
    public function theAppointmentsTabListsTheAppointmentsAndPreparesTheReminder(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 10:00:00');
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi', 'mobile' => '333 123 4567']);
        $at = fn (string $start, array $data = []) => \App\Models\Appointment::factory()->create([
            'patient_id' => $patient->id, 'title' => 'Terapia manuale', 'price' => 50,
            'starts_at' => $start, 'ends_at' => \Illuminate\Support\Carbon::parse($start)->addMinutes(30), ...$data,
        ]);
        $at('2026-12-07 09:15:00');
        $old = $at('2026-11-20 09:15:00');
        $at('2026-11-21 09:15:00', ['status' => \App\Enums\AppointmentStatus::Cancelled]);

        $page = Livewire::withQueryParams(['tab' => 'appuntamenti'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Appuntamenti', 'Pacchetti', 'Riepilogo appuntamenti', 'Stampa', 'Prossimi appuntamenti', 'Appuntamenti passati', '1 seduta da pagare'])
            ->assertSee(['Lun 7 dic 2026', '10:15 - 10:45', 'Ven 20 nov 2026'])
            ->assertDontSee('Sab 21 nov 2026')
            ->assertSee(['Reminder appuntamenti', 'Prossimi appuntamenti', 'Tutti gli appuntamenti', 'Invia per email', 'Invia su WhatsApp'])
            // Under the three buttons, not active yet.
            ->assertDontSee('Vai al calendario')
            ->assertSeeInOrder(['Riepilogo appuntamenti', 'Stampa', 'Attiva reminder automatici']);

        // The recap proposed in the window, to be changed.
        $next = $page->instance()->appointmentsReminderMessage('next');
        $this->assertStringContainsString('lunedì 7 dicembre 2026 alle 10:15', $next['message']);
        // Never what the therapy is for.
        $this->assertStringNotContainsString('Terapia manuale', $next['message']);
        $this->assertStringNotContainsString('20 novembre', $next['message']);
        $this->assertStringContainsString('20 novembre', $page->instance()->appointmentsReminderMessage('all')['message']);

        // WhatsApp: the message as changed, in the chat.
        $url = $page->instance()->sendAppointmentsReminder('next', 'whatsapp', $next['message']."\nA presto!");
        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $this->assertStringContainsString(rawurlencode('A presto!'), $url);
        $this->assertTrue(AccessLog::where('event', 'whatsapp_reminder')->where('subject_id', $patient->id)->exists());

        // Email: sent right away, with its subject.
        \Illuminate\Support\Facades\Mail::fake();
        $patient->update(['email' => 'mario@example.test']);
        $page->call('sendAppointmentsReminder', 'next', 'email', 'Ci vediamo lunedì', 'Promemoria')
            ->assertReturned('')->assertNotified('Reminder inviato per email a mario@example.test');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TreatmentNoteMail::class, fn ($mail) => $mail->hasTo('mario@example.test') && $mail->customSubject === 'Promemoria' && $mail->body === 'Ci vediamo lunedì');
        $this->assertTrue(AccessLog::where('event', 'email_reminder')->where('subject_id', $patient->id)->exists());
        $page->call('sendAppointmentsReminder', 'next', 'email', 'Ci vediamo', '')->assertReturned(null)->assertNotified('Scrivi l’oggetto dell’email');

        $page->call('setAppointmentPaid', $old->id, true)->assertSee('0 sedute da pagare');
        $this->assertTrue($old->fresh()->paid);

        // Without a mobile number it is not sent on WhatsApp.
        $patient->update(['mobile' => null]);
        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->call('sendAppointmentsReminder', 'next', 'whatsapp', 'Ciao')->assertReturned(null)->assertNotified('Il paziente non ha un cellulare valido');

        // "Stampa"
        $request = \Illuminate\Http\Request::create('/');
        $request->setUserResolver(fn () => auth()->user());
        $response = (new \App\Http\Controllers\Gestionale\PatientAppointmentsPrintController)($request, $patient->id);
        $this->assertStringContainsString('Appuntamenti di Bianchi Luca', $response->getContent());
        $this->assertStringContainsString('Lun 7 dic 2026', $response->getContent());
        $this->assertTrue(AccessLog::where('event', 'appointments_printed')->where('subject_id', $patient->id)->exists());
    }

    #[Test]
    public function packagesAreCreatedAndCountTheirSessions(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 10:00:00');
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi']);
        $tens = \App\Models\Service::factory()->create(['name' => 'TENS', 'price' => 20]);
        $manual = \App\Models\Service::factory()->create(['name' => 'Terapia manuale', 'price' => 50]);

        $page = Livewire::withQueryParams(['tab' => 'appuntamenti', 'sezione' => 'packages'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Pacchetti di sedute', 'Nuovo pacchetto', 'Nessun pacchetto per questo paziente'])
            ->call('openPackage')
            ->assertSee(['Nuovo pacchetto · Bianchi Luca', 'Cerca nel listino, oppure scrivi un nome nuovo', '+ Crea da zero'])
            ->set('packageSearch', 'ten')
            ->assertSee(['TENS', '20,00 € a seduta', '+ Crea «ten»'])
            ->call('startPackage', $tens->id)
            ->assertSet('packageForm.name', 'TENS')
            ->assertSet('packageForm.items.0.price', '20,00')
            ->assertSee(['listino 20,00 €', 'Mancano le sedute'])
            ->set('packageForm.name', '')
            ->assertSee('Manca il nome')
            ->set('packageForm.name', 'Promo natale')
            ->set('packageForm.items.0.sessions', '3')
            ->call('addPackageItem')
            ->set('packageForm.items.1.service_id', (string) $manual->id)
            ->assertSet('packageForm.items.1.price', '50,00')
            ->set('packageForm.items.1.sessions', '5')
            ->assertSee(['60,00 €', '250,00 €', '8 sedute · 310,00 €'])
            ->assertDontSee('Manca il nome')
            ->call('createPackage')
            ->assertHasNoErrors()
            ->assertNotified('Pacchetto creato')
            ->assertSet('packageStep', null)
            ->assertSee(['Promo natale', '8 da programmare · 0 usate di 8', 'Riepilogo', 'Sedute per trattamento', '3 da programmare', 'di 5', '310,00 €']);

        $package = \App\Models\SessionPackage::sole();
        $this->assertSame(['TENS', 'Terapia manuale'], $package->items->pluck('service_name')->all());

        // Appointments of the patient with a treatment of the package can be added to it.
        $done = \App\Models\Appointment::factory()->create(['patient_id' => $patient->id, 'service_id' => $tens->id, 'title' => 'TENS', 'starts_at' => '2026-11-30 09:00:00', 'ends_at' => '2026-11-30 09:30:00']);
        $next = \App\Models\Appointment::factory()->create(['patient_id' => $patient->id, 'service_id' => $tens->id, 'title' => 'TENS', 'starts_at' => '2026-12-03 09:00:00', 'ends_at' => '2026-12-03 09:30:00']);
        \App\Models\Appointment::factory()->create(['patient_id' => $patient->id, 'title' => 'Visita', 'starts_at' => '2026-12-04 09:00:00', 'ends_at' => '2026-12-04 09:30:00']);

        $page->call('$refresh')
            ->assertSee('Appuntamenti da aggiungere al pacchetto')
            ->call('linkAppointment', $package->id, $done->id)
            ->call('linkAppointment', $package->id, $next->id)
            ->assertSee(['6 da programmare · 1 usate di 8', 'Usata', 'Programmata']);
        $this->assertSame($package->items[0]->id, $next->fresh()->session_package_item_id);

        // An appointment of another treatment cannot be added.
        $visit = \App\Models\Appointment::where('title', 'Visita')->sole();
        $page->call('linkAppointment', $package->id, $visit->id)->assertStatus(422);
        $this->assertNull($visit->fresh()->session_package_item_id);
    }

    #[Test]
    public function aPackageCanBeDeletedKeepingItsAppointments(): void
    {
        $patient = Patient::factory()->create();
        $service = \App\Models\Service::factory()->create(['name' => 'TENS', 'price' => 20]);
        $package = \App\Models\SessionPackage::create(['patient_id' => $patient->id, 'name' => 'Pacchetto 10 tens']);
        $item = $package->items()->create(['service_id' => $service->id, 'service_name' => 'TENS', 'sessions' => 10, 'unit_price' => 20]);
        $appointment = \App\Models\Appointment::factory()->create(['patient_id' => $patient->id, 'service_id' => $service->id, 'session_package_item_id' => $item->id]);

        Livewire::withQueryParams(['tab' => 'appuntamenti', 'sezione' => 'packages'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Pacchetto 10 tens', '9 da programmare · 0 usate di 10', '200,00 €'])
            ->callAction('deletePackage', arguments: ['package' => $package->id])
            ->assertNotified('Pacchetto eliminato')
            ->assertSee('Nessun pacchetto per questo paziente');

        $this->assertModelMissing($package);
        $this->assertNull($appointment->fresh()->session_package_item_id);
        $this->assertTrue(AccessLog::where('event', 'created')->where('subject_type', $package->getMorphClass())->exists());
    }

    #[Test]
    public function theTreatmentDiaryIsWrittenChangedAndDeleted(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 12:26:00');
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi']);

        $page = Livewire::withQueryParams(['tab' => 'diario'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Diario trattamenti', 'Nessun trattamento', 'Aggiungi il primo trattamento del paziente.', 'Nuovo trattamento'])
            ->call('newNote')
            ->assertSet('editingNote', 'new')
            ->assertSee(['Paragrafo', 'Salva', 'Annulla'])
            ->call('saveNote', null, '2026-12-01', '<p>test <script>alert(1)</script><b onclick="x()">forte</b></p>')
            ->assertHasNoErrors()
            ->assertSet('editingNote', null)
            ->assertNotified('Trattamento aggiunto')
            ->call('saveNote', null, '2026-12-01', '<p>Lorem ipsum</p>')
            ->assertSeeInOrder(['#2', '1 dic 2026', 'Creato da te', 'Lorem ipsum', '#1', 'test'])
            ->assertSee('Modificato il 01/12/26, 13:26')
            ->assertSeeHtml('<b>forte</b>')
            ->assertDontSeeHtml('<script>alert');

        [$second, $first] = [\App\Models\TreatmentNote::where('number', 2)->sole(), \App\Models\TreatmentNote::where('number', 1)->sole()];

        // The text is encrypted in the database.
        $this->assertStringNotContainsString('Lorem', \Illuminate\Support\Facades\DB::table('treatment_notes')->where('id', $second->id)->value('body'));

        // An empty text or a wrong date is refused.
        $page->call('saveNote', null, '2026-12-01', '<p> </p>')->assertHasErrors('noteBody')
            ->call('saveNote', null, 'ieri', '<p>x</p>')->assertHasErrors('noteDate');
        $this->assertSame(2, \App\Models\TreatmentNote::count());

        $page->call('editNote', $first->id)
            ->assertSet('editingNote', (string) $first->id)
            ->assertSee('Modifica')
            ->call('saveNote', $first->id, '2026-11-28', '<p>cambiato</p>')
            ->assertNotified('Trattamento aggiornato')
            ->assertSee(['28 nov 2026', 'cambiato']);
        $this->assertSame('<p>cambiato</p>', $first->fresh()->body);

        $page->assertSee(['Storico invii FSE', 'Nessun invio FSE per questo trattamento.', 'Condividi', 'Collaborazione clinica', 'Non ci sono altri collaboratori attivi nello studio con cui condividere.', 'Elimina', 'operazione irreversibile'])
            ->call('deleteNote', $second->id)
            ->assertNotified('Trattamento n° 2 eliminato');
        $this->assertModelMissing($second);
        $this->assertTrue(AccessLog::where('event', 'force_deleted')->where('subject_id', $second->id)->exists());

        // Notes of another patient cannot be reached from this page.
        $other = \App\Models\TreatmentNote::create(['patient_id' => Patient::factory()->create()->id, 'number' => 1, 'treated_on' => '2026-12-01', 'body' => '<p>altro</p>']);
        try {
            $page->call('deleteNote', $other->id);
            $this->fail('A note of another patient was reachable.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertModelExists($other);
        $this->assertStringNotContainsString('altro', $patient->fresh()->toJson());
    }

    #[Test]
    public function aTreatmentHasItsSectionsEncryptedAndTheOldTextIsTrattamentoSvolto(): void
    {
        $patient = Patient::factory()->create();
        // Written before the sections: only its text, and the plain "Ragionamento clinico" of the first version.
        $old = \App\Models\TreatmentNote::create(['patient_id' => $patient->id, 'number' => 1, 'treated_on' => '2026-12-01', 'body' => '<p>Mobilizzazione lombare</p>', 'reasoning_hypothesis' => "Lombalgia\nda carico"]);

        $page = Livewire::withQueryParams(['tab' => 'diario'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertDontSee('Ragionamento clinico')
            ->assertSeeInOrder(['Ipotesi attuale', 'Lombalgia', 'da carico', 'Trattamento svolto', 'Mobilizzazione lombare'])
            ->assertSeeHtml('<p>Lombalgia<br />')
            // The editor: the five sections in order, with one toolbar.
            ->call('editNote', $old->id)
            ->assertSeeInOrder(['Grassetto', 'Ipotesi attuale', 'Cosa penso stia succedendo.', 'Trattamento svolto', 'Risposta al trattamento', 'dopo la seduta.', 'Esercizi per casa', 'Prossima seduta', 'Cosa rivalutare, proseguire o modificare.'])
            ->assertSeeHtml('data-note-field="home_exercises"')
            ->assertSee('Mobilizzazione lombare');

        $page->call('saveNote', $old->id, '2026-12-01', [
            'reasoning_hypothesis' => '<p>Lombalgia meccanica</p>',
            'body' => '<p>Mobilizzazione lombare</p>',
            'reasoning_response' => '<p><br></p>',
            'home_exercises' => '<ul><li>Ponte</li><li>Gatto <b>cammello</b><script>alert(1)</script></li></ul>',
            'reasoning_next' => '<p>Rivalutare flessione</p>',
        ])
            ->assertNotified('Trattamento aggiornato')
            ->assertSeeInOrder(['Ipotesi attuale', 'Lombalgia meccanica', 'Trattamento svolto', 'Mobilizzazione lombare', 'Esercizi per casa', 'Ponte', 'Prossima seduta', 'Rivalutare flessione'])
            ->assertSeeHtml('<b>cammello</b>')
            ->assertDontSeeHtml('<script>alert(1)');

        $old->refresh();
        $this->assertSame('<p>Mobilizzazione lombare</p>', $old->body);
        $this->assertNull($old->reasoning_response);
        $row = \Illuminate\Support\Facades\DB::table('treatment_notes')->where('id', $old->id)->first();
        foreach (['body' => 'Mobilizzazione', 'reasoning_hypothesis' => 'Lombalgia', 'home_exercises' => 'Ponte', 'reasoning_next' => 'Rivalutare'] as $column => $text) {
            $this->assertStringNotContainsString($text, $row->{$column});
        }
        $this->assertStringNotContainsString('Ponte', $old->toJson());

        // A new treatment with only "Esercizi per casa"; all empty is refused.
        $page->call('saveNote', null, '2026-12-02', ['home_exercises' => '<p>Camminare</p>'])->assertHasNoErrors();
        $new = \App\Models\TreatmentNote::where('number', 2)->sole();
        $this->assertSame('', $new->body);
        $this->assertSame('<p>Camminare</p>', $new->home_exercises);
        $page->call('saveNote', null, '2026-12-02', ['body' => '<p> </p>', 'reasoning_next' => '<p><br></p>'])->assertHasErrors('noteBody');

        // The message to the patient: only the exercises for home.
        $message = \App\Services\Gestionale\TreatmentNoteSender::defaultMessage($old->fresh());
        $this->assertStringContainsString(":\n\n• Ponte\n• Gatto cammello\n\nA presto", $message);
        $this->assertStringNotContainsString('Mobilizzazione', $message);
        $this->assertStringNotContainsString('Lombalgia', $message);
        $this->assertStringNotContainsString('Rivalutare', $message);
    }

    #[Test]
    public function cancellaValutazioneDeletesAnEvaluationOrAScaleFromTheList(): void
    {
        $patient = Patient::factory()->create();
        $first = \App\Models\PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Prima', 'content' => '<p>uno</p>', 'created_at' => now()->subDay()]);
        $second = \App\Models\PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Seconda', 'content' => '<p>due</p>']);
        $scale = RolandMorrisResult::create(['patient_id' => $patient->id, 'filled_by' => 'therapist']);
        $scaleKey = 'roland_morris-'.$scale->id;
        $other = \App\Models\PatientEvaluation::create(['patient_id' => Patient::factory()->create()->id, 'title' => 'Altro paziente', 'content' => '<p>x</p>']);

        $page = Livewire::withQueryParams(['tab' => 'valutazioni', 'valutazione' => $first->id])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            // Three dots next to each item of the list, with "Cancella valutazione" (and a confirmation).
            ->assertSee(['Cancella valutazione', 'Non si può annullare.'])
            ->assertSeeHtml('wire:click="deleteEvaluationItem(\''.$first->id.'\')"')
            ->assertSeeHtml('wire:click="deleteEvaluationItem(\''.$scaleKey.'\')"');
        $this->assertSame(3, substr_count($page->html(), 'wire:click="deleteEvaluationItem('));

        // The one shown: deleted, then the latest is shown.
        $page->call('deleteEvaluationItem', (string) $first->id)
            ->assertNotified('Valutazione cancellata')
            ->assertSet('evaluationId', null)
            ->assertDontSee('<strong>Prima</strong>', false);
        $this->assertModelMissing($first);
        $this->assertTrue(AccessLog::where(['event' => 'force_deleted', 'subject_type' => $first->getMorphClass(), 'subject_id' => $first->id])->exists());

        // A scale filled in.
        $page->call('deleteEvaluationItem', $scaleKey)->assertNotified('Valutazione cancellata');
        $this->assertModelMissing($scale);
        $this->assertModelExists($second);

        // Not of this patient, or not existing: 404, nothing deleted.
        $page->call('deleteEvaluationItem', (string) $other->id)->assertStatus(404);
        $this->assertModelExists($other);
    }

    #[Test]
    public function aUserWhoCannotDeleteDoesNotSeeCancellaValutazione(): void
    {
        $patient = Patient::factory()->create();
        $evaluation = \App\Models\PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Prima', 'content' => '<p>uno</p>']);
        \Illuminate\Support\Facades\Gate::before(fn ($user, string $ability) => $ability === 'delete' ? false : null);

        Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertDontSee('Cancella valutazione')
            ->call('deleteEvaluationItem', (string) $evaluation->id)
            ->assertStatus(404);
        $this->assertModelExists($evaluation);
    }

    #[Test]
    public function theEvaluationsTabStartsFromTheDefaultSheetAndKeepsTheSavedOnes(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 14:05:00');
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi']);
        \App\Models\EvaluationTemplate::query()->update(['is_default' => false]);
        $default = \App\Models\EvaluationTemplate::create(['name' => 'Scheda base', 'content' => '<h2>Osservazione</h2><p>Motivo della visita?</p>', 'is_default' => true]);

        // Nothing saved yet: the default sheet, ready to become the first evaluation.
        $page = Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Prima Valutazione', 'Osservazione', 'Motivo della visita?', 'Modifica', 'Body chart'])
            // The Valutazioni box is there also before the first evaluation, above the body chart (without the search).
            ->assertSeeInOrder(['<h3>Valutazioni</h3>', 'Invia questionario', 'Nuova', 'Nessuna valutazione ancora.', 'Body chart'], false)
            ->assertDontSee('Cerca valutazioni...')
            ->assertSee(['Schede di valutazione', 'Scegli la scheda per la nuova valutazione.', 'Scheda vuota', 'Tutte', 'I miei', 'Scale di valutazione', 'Più recenti']);
        $sheets = collect($page->instance()->evaluationSheets());
        $this->assertTrue($sheets->firstWhere('key', 'tpl:'.$default->id)['default']);
        // The scales open their own page.
        $this->assertSame(['library', \App\Filament\Resources\Patients\PatientResource::getUrl('new-scale', ['record' => $patient->id, 'scale' => 'roland_morris'])],
            [$sheets->firstWhere('key', 'scale:roland_morris')['group'], $sheets->firstWhere('key', 'scale:roland_morris')['url']]);
        $barthelSheet = \App\Models\EvaluationTemplate::create(['name' => 'Indice di Barthel', 'content' => '<p>Barthel</p>']);

        // "Modifica" opens the editor on a copy of the default sheet.
        $editor = Livewire::test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => $patient->id])
            ->assertSet('name', 'Prima valutazione')
            ->assertSet('content', $default->content)
            ->assertSee('Torna a Rossi Mario')
            ->call('save', '<h2>Osservazione</h2><p>Mal di schiena <script>x</script></p>');
        $evaluation = \App\Models\PatientEvaluation::sole();
        $editor->assertRedirect(\App\Filament\Resources\Patients\PatientResource::getUrl('evaluation', ['record' => $patient->id, 'evaluation' => $evaluation->id]));
        $this->assertSame('<h2>Osservazione</h2><p>Mal di schiena </p>', $evaluation->content);
        $this->assertSame('tpl:'.$default->id, $evaluation->source);
        $this->assertStringNotContainsString('Mal di schiena', \Illuminate\Support\Facades\DB::table('patient_evaluations')->value('content'));
        $this->assertSame($default->fresh()->content, '<h2>Osservazione</h2><p>Motivo della visita?</p>');

        // Saved: shown with its dates, in the list, with print and send.
        Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['Prima valutazione', 'Creato il', '01/12/2026', 'Modificato il', '01/12/2026, 15:05', 'Mal di schiena', 'Valutazioni', 'Cerca valutazioni...', 'Creata da te', '01/12, 15:05'])
            // No + button on the left of Modifica: "Nuova" is in the Valutazioni box (always shown).
            ->assertDontSeeHtml('aria-label="Nuova valutazione"')
            ->call('sendEvaluation')
            ->assertNotified('Invio della valutazione disponibile a breve')
            // "Invia questionario" next to "Nuova" (not implemented yet).
            ->assertSeeInOrder(['Invia questionario', 'Nuova'])
            // Its popup lists the Scale di valutazione.
            ->assertSee(['Scegli una scheda delle Scale di valutazione da inviare al paziente.', 'Roland and Morris Disability Questionnaire', 'Invia per email', 'Invia su WhatsApp'])
            ->call('sendQuestionnaire', 'inesistente', 'email')
            ->assertNotified('Scheda non trovata');
        $this->assertTrue(AccessLog::where('event', 'viewed')->where('subject_type', $evaluation->getMorphClass())->exists());

        // A second one from the library or blank.
        Livewire::withQueryParams(['scheda' => 'tpl:'.$barthelSheet->id])
            ->test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => $patient->id])
            ->assertSet('name', 'Indice di Barthel')
            ->assertSet('source', 'tpl:'.$barthelSheet->id)
            ->call('save', '<p>Barthel 80</p>');
        Livewire::withQueryParams(['scheda' => 'vuota'])
            ->test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => $patient->id])
            ->assertSet('content', '')
            ->assertSet('name', 'Nuova valutazione');
        $barthel = \App\Models\PatientEvaluation::where('title', 'Indice di Barthel')->sole();

        Livewire::withQueryParams(['tab' => 'valutazioni', 'valutazione' => $evaluation->id])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee('Mal di schiena')
            ->call('showEvaluation', $barthel->id)
            ->assertSee('Barthel 80')
            ->assertDontSee('Mal di schiena');

        // Changing it and printing it.
        Livewire::test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => $patient->id, 'evaluationParam' => $evaluation->id])
            ->assertSet('name', 'Prima valutazione')
            ->assertSee('Salvata alle 15:05')
            ->set('name', 'Prima valutazione lombare')
            ->call('save', '<p>aggiornata</p>')
            ->assertNoRedirect();
        $this->assertSame('Prima valutazione lombare', $evaluation->fresh()->title);

        $request = \Illuminate\Http\Request::create('/');
        $request->setUserResolver(fn () => auth()->user());
        $html = (new \App\Http\Controllers\Gestionale\PatientEvaluationPrintController)($request, $patient->id, $evaluation->id)->getContent();
        $this->assertStringContainsString('Prima valutazione lombare', $html);
        $this->assertStringContainsString('aggiornata', $html);
        $this->assertTrue(AccessLog::where('event', 'evaluation_printed')->where('subject_id', $evaluation->id)->exists());

        // An evaluation of another patient is not reachable from this patient.
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => Patient::factory()->create()->id, 'evaluationParam' => $evaluation->id]);
    }

    #[Test]
    public function anEvaluationIsSavedByItselfEvery15Seconds(): void
    {
        $patient = Patient::factory()->create();
        $editor = Livewire::withQueryParams(['scheda' => 'vuota'])
            ->test(\App\Filament\Resources\Patients\Pages\PatientEvaluationEditor::class, ['record' => $patient->id]);
        $this->assertSame(15, $editor->instance()->autosaveSeconds());
        $editor->assertSee('autosave = 15', false);

        // A title not valid yet: skipped without messages.
        $editor->set('name', '')->call('save', '<p>bozza</p>', true)->assertReturned(false)->assertNotNotified()->assertHasNoErrors();
        $this->assertSame(0, \App\Models\PatientEvaluation::count());

        // A new evaluation is created but the page stays (no reload while writing), quietly.
        $editor->set('name', 'Valutazione spalla')->call('save', '<p>bozza</p>', true)
            ->assertReturned(true)->assertNoRedirect()->assertNotNotified();
        $evaluation = \App\Models\PatientEvaluation::sole();
        $editor->assertSet('recordId', $evaluation->id);

        // Then the same one is updated.
        $editor->call('save', '<p>bozza 2</p>', true);
        $this->assertSame(1, \App\Models\PatientEvaluation::count());
        $this->assertSame('<p>bozza 2</p>', $evaluation->fresh()->content);

        // The other editors only save with "Salva".
        $this->assertNull((new \App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor)->autosaveSeconds());
    }

    #[Test]
    public function aScaleIsFilledInByThePhysiotherapistAndShownInTheValutazioniTab(): void
    {
        $this->travelTo('2026-12-03 10:00');
        $patient = Patient::factory()->create(['last_name' => 'Rossi', 'first_name' => 'Mario']);

        // "Nuova valutazione" › Roland and Morris: the questionnaire and the part of the physiotherapist.
        $editor = Livewire::test(PatientScaleEditor::class, ['record' => $patient->id, 'scaleParam' => 'roland_morris'])
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Torna a Rossi Mario', 'Parte del terapista', 'Osservazioni:', 'clinicamente rilevante'])
            ->set('answers.q1', 'si')
            ->set('answers.q2', 'si')
            ->set('answers.q3', 'no')
            ->set('notes', 'Dolore al mattino')
            ->call('save')
            ->assertNotified('Scala salvata');
        $result = RolandMorrisResult::sole();
        $editor->assertRedirect(\App\Filament\Resources\Patients\PatientResource::getUrl('scale', ['record' => $patient->id, 'scale' => 'roland_morris', 'result' => $result->id]));
        $this->assertSame(['si', 'si', 'no', null], [$result->q1, $result->q2, $result->q3, $result->q4]);
        $this->assertSame([2, 'Dolore al mattino', 'therapist', auth()->id()], [$result->total(), $result->notes, $result->filled_by, $result->created_by]);
        $this->assertNotSame('Dolore al mattino', \Illuminate\Support\Facades\DB::table('scale_roland_morris')->value('notes'));

        // An answer that is not an option is refused.
        Livewire::test(PatientScaleEditor::class, ['record' => $patient->id, 'scaleParam' => 'roland_morris', 'resultParam' => $result->id])
            ->assertSet('answers.q1', 'si')
            ->assertSee('Salvata alle')
            ->set('answers.q1', 'forse')
            ->call('save')
            ->assertNotified('Risposta non valida: domanda 1');
        $this->assertSame('si', $result->fresh()->q1);

        // In the tab, with an evaluation: the list has both, the latest first.
        $this->travel(1)->hours();
        \App\Models\PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Valutazione lombare', 'content' => '<p>Contenuto lombare</p>']);
        $key = 'roland_morris-'.$result->id;
        Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSeeInOrder(['Valutazione lombare', 'Roland and Morris Disability Questionnaire'])
            ->call('showScaleResult', $key)
            ->assertSet('scaleResultKey', $key)
            ->assertSee(['Parte del terapista', 'Dolore al mattino', 'Totale:', 'Creata da te'])
            ->assertSeeHtml('href="'.e(\App\Filament\Resources\Patients\PatientResource::getUrl('scale', ['record' => $patient->id, 'scale' => 'roland_morris', 'result' => $result->id])).'"')
            ->assertDontSee('Contenuto lombare');
        $this->assertTrue(AccessLog::where('event', 'viewed')->where('subject_type', $result->getMorphClass())->where('subject_id', $result->id)->exists());

        // The observations stay editable from the tab, also after it was filled in.
        $tab = Livewire::withQueryParams(['tab' => 'valutazioni', 'scala' => $key])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSeeHtml('Salva osservazioni');
        $this->assertTrue($tab->instance()->saveScaleNotes($key, '  Migliora camminando  '));
        $tab->assertNotified('Osservazioni salvate');
        $this->assertSame(['Migliora camminando', 'si'], [$result->fresh()->notes, $result->fresh()->q1]);
        $this->assertFalse($tab->instance()->saveScaleNotes($key, str_repeat('a', 5001)));
        $this->assertSame('Migliora camminando', $result->fresh()->notes);
        $this->assertThrows(fn () => $tab->instance()->saveScaleNotes('roland_morris-999', 'x'), \Symfony\Component\HttpKernel\Exception\HttpException::class);

        // Another patient's scale is not reachable; an unknown scale does not exist.
        $other = Patient::factory()->create();
        $this->assertThrows(fn () => Livewire::test(PatientScaleEditor::class, ['record' => $other->id, 'scaleParam' => 'roland_morris', 'resultParam' => $result->id]), \Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(PatientScaleEditor::class, ['record' => $patient->id, 'scaleParam' => 'inesistente'])->assertNotFound();
    }

    #[Test]
    public function aWalkTestIsMeasuredWithDecimalCommas(): void
    {
        $patient = Patient::factory()->create();

        Livewire::test(PatientScaleEditor::class, ['record' => $patient->id, 'scaleParam' => 'walk_10m'])
            ->assertSee(['10 Meter Walk Test (10MWT)', 'Velocità massima (facoltativa)', 'Parte del terapista'])
            ->set('answers.comfortable_1', '400')
            ->call('save')
            ->assertNotified('Risposta non valida: Prova 1');
        $this->assertSame(0, \App\Models\Scales\TenMeterWalkResult::count());

        Livewire::test(PatientScaleEditor::class, ['record' => $patient->id, 'scaleParam' => 'walk_10m'])
            ->set('answers.comfortable_1', '12,5')
            ->set('answers.comfortable_2', ' 11.5 ')
            ->set('answers.aid', 'Bastone')
            ->call('save')
            ->assertNotified('Scala salvata');
        $result = \App\Models\Scales\TenMeterWalkResult::sole();
        $this->assertSame(['12.5', '11.5', null, 'Bastone'], [$result->comfortable_1, $result->comfortable_2, $result->comfortable_3, $result->aid]);
        $this->assertSame([0.83, 'Più di 0,8 m/s'], [$result->total(), $result->interpretation()['label']]);
        $this->assertNotSame('12.5', \Illuminate\Support\Facades\DB::table('scale_walk_10m')->value('comfortable_1'));

        Livewire::withQueryParams(['tab' => 'valutazioni', 'scala' => 'walk_10m-'.$result->id])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee(['10 Meter Walk Test (10MWT)', '12,50', '0,83', 'm/s', 'Bastone', 'Deambulazione nella comunità']);
    }

    #[Test]
    public function theEvaluationEditorOpensFromItsAddresses(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole(\App\Models\User::PHYSIOTHERAPIST_ROLE);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $patient = Patient::factory()->create();
        $evaluation = \App\Models\PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Prova', 'content' => '<p>contenuto prova</p>']);

        $this->actingAs($user)
            ->get(\App\Filament\Resources\Patients\PatientResource::getUrl('new-evaluation', ['record' => $patient->id, 'scheda' => 'vuota']))
            ->assertOk()
            ->assertSee('Nuova valutazione');
        $this->get(\App\Filament\Resources\Patients\PatientResource::getUrl('evaluation', ['record' => $patient->id, 'evaluation' => $evaluation->id]))
            ->assertOk()
            ->assertSee('contenuto prova');
        $this->get(\App\Filament\Resources\Patients\PatientResource::getUrl('evaluation', ['record' => Patient::factory()->create()->id, 'evaluation' => $evaluation->id]))
            ->assertNotFound();
    }

    #[Test]
    public function theBodyChartKeepsOnlyCleanLinesAndTextsEncrypted(): void
    {
        $patient = Patient::factory()->create();
        $page = Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);

        $id = $page->instance()->saveBodyChart(null, [
            ['type' => 'path', 'points' => [[10, 20], [5000, -3], ['x', 1]], 'color' => '#e60000', 'width' => 6, 'opacity' => 0.8],
            ['type' => 'text', 'text' => "<b>Dolore</b>\n", 'x' => 100, 'y' => 50, 'color' => '#000000', 'size' => 24, 'opacity' => 1],
            ['type' => 'path', 'points' => [[1, 1]], 'color' => 'url(javascript:x)', 'width' => 6],
            ['type' => 'script', 'text' => 'x', 'x' => 1, 'y' => 1, 'color' => '#000000'],
        ]);

        $chart = \App\Models\BodyChart::findOrFail($id);
        $this->assertSame($patient->id, $chart->patient_id);
        $this->assertCount(2, $chart->elements);
        $this->assertEquals([[10, 20], [1200, 0]], $chart->elements[0]['points']);
        $this->assertSame('<b>Dolore</b>', $chart->elements[1]['text']);
        $this->assertStringNotContainsString('Dolore', DB::table('body_charts')->value('elements'));

        // The card shows the latest drawing, the text escaped.
        Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSeeHtml('&lt;b&gt;Dolore&lt;/b&gt;')
            ->assertSeeHtml('points="10,20 1200,0"');

        // Updating keeps the same chart; another patient's chart cannot be touched.
        $this->assertSame($id, $page->instance()->saveBodyChart($id, []));
        $this->assertSame([], $chart->fresh()->elements);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(ViewPatient::class, ['record' => Patient::factory()->create()->getRouteKey()])->instance()->saveBodyChart($id, []);
    }
}
