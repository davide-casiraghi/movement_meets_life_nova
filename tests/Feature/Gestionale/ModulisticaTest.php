<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\ImpostazioniConsensi;
use App\Filament\Pages\Modulistica;
use App\Models\ConsentType;
use App\Filament\Resources\FormTemplates\FormTemplateResource;
use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\AccessLog;
use App\Models\FormTemplate;
use App\Models\Patient;
use App\Services\Gestionale\FormDocuments;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ModulisticaTest extends TestCase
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
    public function myFormsAndTheLibraryAreListed(): void
    {
        Livewire::test(Modulistica::class)
            ->assertSee(['Modulistica', 'I tuoi moduli e la libreria Standard', 'Nuovo modulo', 'I miei moduli', 'Ancora nessun modulo tuo', 'Vai alla libreria'])
            ->set('tab', 'library')
            ->assertSee(['I moduli della libreria si usano subito', 'Ho capito', 'Consenso informato al trattamento fisioterapico e al preventivo', 'GDPR - Consenso al trattamento dei dati personali e sensibili', 'Firma', 'Genera'])
            ->searchTable('gdpr')
            ->assertSee('GDPR - Consenso')
            ->assertDontSee('Consenso informato al trattamento')
            ->callTableAction('sign', 'gdpr')
            ->assertActionMounted('signForms');

        $template = FormTemplate::create(['name' => 'Scheda anamnestica', 'content' => '<p>Ciao</p>']);

        Livewire::test(Modulistica::class)
            ->assertCanSeeTableRecords([$template])
            ->assertSee('Scheda anamnestica');
    }

    #[Test]
    public function aNewFormIsSavedWithSanitizedHtml(): void
    {
        Livewire::test(FormTemplateEditor::class)
            ->assertSee(['Torna alla modulistica', 'Salva', 'Nome del modulo', 'Inserisci placeholder', 'Incolla', 'Nome e cognome'])
            ->call('save', '<p>Testo</p>')
            ->assertHasErrors('name')
            ->set('name', 'Consenso massaggio')
            ->call('save', '<h2 style="text-align: center">Consenso</h2><p onclick="x()">Io, <b>{{paziente.nome_completo}}</b><script>alert(1)</script></p><img src=x onerror=alert(1)>')
            ->assertHasNoErrors()
            ->assertRedirect(FormTemplateResource::getUrl('edit', ['record' => 1]));

        $template = FormTemplate::firstOrFail();
        $this->assertSame('Consenso massaggio', $template->name);
        $this->assertSame('<h2 style="text-align: center">Consenso</h2><p>Io, <b>{{paziente.nome_completo}}</b></p>', $template->content);

        // Editing keeps the record.
        Livewire::test(FormTemplateEditor::class, ['record' => $template->id])
            ->assertSet('name', 'Consenso massaggio')
            ->set('name', 'Consenso al massaggio')
            ->call('save', '<p>Nuovo</p>')
            ->assertNoRedirect();

        $this->assertSame('Consenso al massaggio', $template->fresh()->name);
        $this->assertSame(1, FormTemplate::count());
    }

    #[Test]
    public function onlyPhysiotherapistsUseTheModulistica(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(Modulistica::getUrl())->assertForbidden();
        $this->get(FormTemplateResource::getUrl('create'))->assertForbidden();
    }

    #[Test]
    public function theConsentIsFilledWithThePatientData(): void
    {
        $patient = Patient::factory()->create([
            'first_name' => 'Fiorenzo', 'last_name' => 'Casiraghi', 'birth_date' => '1949-08-07',
            'address' => 'Via Roma 1', 'postal_code' => '23880', 'city' => 'Casatenovo', 'province' => 'LC',
            'mobile' => '+39 333 1234567', 'email' => 'fiorenzo@example.test',
        ]);
        $representative = $patient->representatives()->create(['role' => 'parent', 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'fiscal_code' => 'X1']);

        $form = FormDocuments::find('lib:informed_consent');
        $this->assertStringContainsString('dichiara di prestare il proprio consenso al trattamento', $form['html']);
        // The cancellation policy (24 hours, half of the session), in both consents.
        foreach (['lib:informed_consent', 'lib:bodywork_consent'] as $key) {
            $this->assertStringContainsString('disdetti con almeno 24 ore di preavviso e che, in caso contrario, verrà addebitata metà del costo della seduta', FormDocuments::find($key)['html']);
        }

        $html = FormDocuments::fill($form['html'], FormDocuments::values($patient));
        $this->assertStringContainsString('Signor/a <strong>Casiraghi Fiorenzo</strong>', $html);
        $this->assertStringContainsString('Via Roma 1, 23880 Casatenovo (LC)', $html);
        $this->assertStringContainsString('Casiraghi Davide', $html);
        $this->assertStringNotContainsString('{{', $html);
        // The seat is the one of the practice, as on the invoices: not where the patients are received.
        foreach (['lib:informed_consent', 'lib:bodywork_consent', 'lib:gdpr'] as $key) {
            $filled = FormDocuments::fill(FormDocuments::find($key)['html'], FormDocuments::values($patient));
            $this->assertStringContainsString('Con sede in <strong>via don Giovenzana 6/a, Casatenovo (LC), 23880</strong>', $filled);
        }

        // Preview: the placeholders stay; blank: lines to fill in by hand.
        $this->assertStringContainsString('{{paziente.nome_completo}}', FormDocuments::fill($form['html'], FormDocuments::values()));
        $this->assertStringContainsString('Signor/a <strong>____', FormDocuments::fill($form['html'], FormDocuments::values(blank: true)));
        $this->assertSame('<p>&lt;b&gt;</p>', FormDocuments::fill('<p>{{paziente.nome}}</p>', ['paziente.nome' => '<b>']));

        // Bodywork and massage: its own consent, filled the same way.
        $bodywork = FormDocuments::find('lib:bodywork_consent');
        $this->assertStringContainsString('finalità di benessere', $bodywork['html']);
        $bodyworkHtml = FormDocuments::fill($bodywork['html'], FormDocuments::values($patient));
        $this->assertStringContainsString('Signor/a <strong>Casiraghi Fiorenzo</strong>', $bodyworkHtml);
        $this->assertStringNotContainsString('{{', $bodyworkHtml);
        $this->assertNotEmpty(FormDocuments::generate(['lib:bodywork_consent'], $patient, 'patient'));

        $this->assertSame(
            ['patient' => 'Casiraghi Fiorenzo - 07/08/1949 — Paziente', "rep:{$representative->id}" => 'Anna Bianchi — Genitore'],
            FormDocuments::signerOptions($patient),
        );

        $pdf = FormDocuments::generate(['lib:informed_consent'], $patient, "rep:{$representative->id}");
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertDatabaseHas('access_logs', ['event' => 'form_generated', 'subject_id' => $patient->id]);
    }

    #[Test]
    public function generateOpensThePdfInAnotherTabWithPdfJs(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Fiorenzo', 'last_name' => 'Casiraghi', 'birth_date' => '1949-08-07']);

        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->callTableAction('generateForm', 'informed_consent')
            ->assertActionMounted('generate')
            ->setActionData(['patient_id' => $patient->id])
            ->assertActionDataSet(['signer' => 'patient'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('PDF generato');

        // The viewer page (pdf.js) and the PDF it loads; generating it is in the access log.
        $query = ['forms' => ['lib:informed_consent'], 'patient' => $patient->id, 'signer' => 'patient'];
        $this->get(route('filament.gestionale.forms.generated', $query))
            ->assertOk()
            ->assertSee(['Consenso informato al trattamento fisioterapico e al preventivo - Casiraghi Fiorenzo', 'Scarica', 'Stampa'])
            ->assertSee('data-src="'.e(route('filament.gestionale.forms.generated.pdf', $query)).'"', false)
            ->assertSee('data-filename="consenso-informato-al-trattamento-fisioterapico-e-al-preventivo-casiraghi-fiorenzo.pdf"', false)
            ->assertSee('gestionale-pdf-viewer', false);
        $this->assertSame(0, AccessLog::where(['event' => 'form_generated', 'subject_id' => $patient->id])->count());
        $this->get(route('filament.gestionale.forms.generated.pdf', $query))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, AccessLog::where(['event' => 'form_generated', 'subject_id' => $patient->id])->count());
        $this->get(route('filament.gestionale.forms.generated', ['forms' => ['lib:sconosciuto'], 'patient' => $patient->id]))->assertNotFound();

        // A patient is needed, unless the documents are generated blank.
        Livewire::test(Modulistica::class)
            ->mountAction('generate', ['forms' => ['lib:informed_consent']])
            ->callMountedAction()
            ->assertHasActionErrors(['patient_id' => 'required']);

        Livewire::test(Modulistica::class)
            ->mountAction('generate', ['forms' => ['lib:informed_consent']])
            ->setActionData(['blank' => true])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('PDF generato');
        $this->get(route('filament.gestionale.forms.generated.pdf', ['forms' => ['lib:informed_consent'], 'blank' => 1]))->assertOk();

        // The GDPR form.
        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->callTableAction('generateForm', 'gdpr')
            ->assertActionMounted('generate')
            ->setActionData(['patient_id' => $patient->id])
            ->callMountedAction()
            ->assertNotified('PDF generato');

        $gdpr = FormDocuments::fill(FormDocuments::find('lib:gdpr')['html'], FormDocuments::values($patient));
        $this->assertStringContainsString('ART. 7 GDPR', $gdpr);
        $this->assertStringContainsString('Signor/a <strong>Casiraghi Fiorenzo</strong>', $gdpr);
        $this->assertStringContainsString('Fisioterapista Dott. Casiraghi Davide', $gdpr);
    }

    #[Test]
    public function titolareDelloStudioDiIsTheProfessionOfTheSettings(): void
    {
        \App\Models\StudioSetting::create(['data' => ['entity_type' => 'individual', 'first_name' => 'Davide', 'last_name' => 'Casiraghi', 'profession' => 'Fisioterapista e osteopata']]);
        \App\Support\Gestionale\Studio::flush();
        $patient = Patient::factory()->create();

        foreach (['lib:informed_consent', 'lib:gdpr', 'lib:bodywork_consent'] as $key) {
            $html = FormDocuments::fill(FormDocuments::find($key)['html'], FormDocuments::values($patient));
            $this->assertStringContainsString('Titolare dello Studio di <strong>Fisioterapista e osteopata</strong>', $html, $key);
        }
    }

    #[Test]
    public function thePreviewIsAPdfBehindTheLogin(): void
    {
        $url = route('filament.gestionale.forms.pdf', ['form' => 'lib:informed_consent']);

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('filament.gestionale.forms.pdf', ['form' => 'lib:sconosciuto']))->assertNotFound();

        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'informed_consent')
            ->assertMountedActionModalSee(['Libreria Standard', 'Ultima modifica 24 dic 2026', 'Genera PDF'])
            ->assertMountedActionModalDontSee('Duplica')
            ->unmountTableAction()
            // No "Duplica" in the menu of the forms of the Libreria Standard.
            ->assertTableActionDoesNotExist('duplicate', record: 'informed_consent');

        auth()->logout();
        $this->get($url)->assertRedirect('/gestionale/login');
    }

    #[Test]
    public function theConsentCatalogCanBeEdited(): void
    {
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $this->assertStringContainsString("presa visione necessaria", $privacy->details);

        Livewire::test(ImpostazioniConsensi::class)
            ->assertSee(['Impostazioni consensi', 'Indietro', 'Catalogo Consensi', 'Gestisci le tipologie di consenso disponibili per lo studio.', 'Aggiungi', 'Informativa privacy', 'Consenso informato', 'Consenso Marketing', 'Sistema', 'Attivo'])
            ->mountTableAction('edit', $privacy)
            ->assertTableActionDataSet(['name' => 'Informativa privacy', 'is_active' => true, 'is_required' => true, 'sort_order' => 0])
            ->setTableActionData(['is_required' => false, 'sort_order' => '3'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $privacy->refresh();
        $this->assertFalse($privacy->is_required);
        $this->assertSame(3, $privacy->sort_order);

        Livewire::test(ImpostazioniConsensi::class)
            ->callTableAction('create', data: ['name' => 'Consenso foto', 'description' => 'Foto per la valutazione posturale', 'sort_order' => null])
            ->assertHasNoTableActionErrors();

        $photo = ConsentType::where('name', 'Consenso foto')->firstOrFail();
        $this->assertFalse($photo->isSystem());
        $this->assertTrue($photo->is_active);
        $this->assertSame(0, $photo->sort_order);

        $this->assertStringContainsString(ImpostazioniConsensi::getUrl(), Livewire::test(Modulistica::class)->html());
    }

    #[Test]
    public function aFormOfMyFormsIsDuplicatedFromTheMenu(): void
    {
        $form = \App\Models\FormTemplate::create(['name' => 'Consenso onde d’urto', 'content' => '<p>Testo del consenso</p>']);

        Livewire::test(Modulistica::class)
            ->mountTableAction('preview', $form)
            ->assertMountedActionModalDontSee('Duplica')
            ->unmountTableAction()
            ->callTableAction('duplicate', $form)
            ->assertNotified('«Consenso onde d’urto (copia)» creato');

        $copy = \App\Models\FormTemplate::where('name', 'Consenso onde d’urto (copia)')->sole();
        $this->assertNotSame($form->id, $copy->id);
        $this->assertSame('<p>Testo del consenso</p>', $copy->content);
        $this->assertSame('Consenso onde d’urto', $form->fresh()->name);
    }

    #[Test]
    public function firmaSendsTheFormToThePatientChosen(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $patient = \App\Models\Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1980-05-02', 'email' => 'mario@example.com']);

        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->callTableAction('sign', 'gdpr')
            ->assertActionMounted('signForms')
            ->setActionData(['patient_id' => $patient->id, 'signer' => 'patient', 'channel' => 'email'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Documenti inviati per email');

        $request = \App\Models\SignatureRequest::sole();
        $this->assertSame($patient->id, $request->patient_id);
        $this->assertSame(['lib:gdpr'], array_column($request->forms, 'key'));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SignatureRequestMail::class, fn ($mail) => $mail->hasTo('mario@example.com'));
    }

    #[Test]
    public function firmaOfTheSelectedFormsSendsThemAllTogether(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $patient = \App\Models\Patient::factory()->create(['birth_date' => '1980-05-02', 'email' => 'paziente@example.com', 'mobile' => '3331234567']);
        $mine = \App\Models\FormTemplate::create(['name' => 'Consenso onde d’urto', 'content' => '<p>Testo</p>']);
        $other = \App\Models\FormTemplate::create(['name' => 'Consenso tecar', 'content' => '<p>Testo</p>']);

        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->callTableBulkAction('signSelected', ['gdpr', 'informed_consent'])
            ->assertActionMounted('signForms')
            ->setActionData(['patient_id' => $patient->id, 'signer' => 'patient', 'channel' => 'whatsapp'])
            ->callMountedAction()
            ->assertNotified('Messaggio WhatsApp pronto');

        $this->assertEqualsCanonicalizing(['lib:gdpr', 'lib:informed_consent'], array_column(\App\Models\SignatureRequest::sole()->forms, 'key'));

        Livewire::test(Modulistica::class)
            ->callTableBulkAction('signSelected', [$mine, $other])
            ->setActionData(['patient_id' => $patient->id, 'signer' => 'patient', 'channel' => 'email'])
            ->callMountedAction()
            ->assertNotified('Documenti inviati per email');

        $this->assertEqualsCanonicalizing(["tpl:{$mine->id}", "tpl:{$other->id}"], array_column(\App\Models\SignatureRequest::latest('id')->first()->forms, 'key'));
    }

    #[Test]
    public function firmaFromThePreviewSendsThatForm(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $patient = \App\Models\Patient::factory()->create(['birth_date' => null, 'email' => 'paziente@example.com']);

        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'informed_consent')
            ->callMountedAction()
            ->assertNotified();

        // Without the date of birth the link could not be opened: nothing is sent.
        Livewire::test(Modulistica::class)
            ->set('tab', 'library')
            ->callTableAction('sign', 'informed_consent')
            ->setActionData(['patient_id' => $patient->id, 'signer' => 'patient', 'channel' => 'email'])
            ->callMountedAction()
            ->assertNotified('Inserisci la data di nascita del paziente: serve per aprire il link');
        $this->assertSame(0, \App\Models\SignatureRequest::count());
    }
}
