<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\SignatureRequestMail;
use App\Models\FormTemplate;
use App\Models\Patient;
use App\Models\SignatureRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Scheda paziente > ⋮ > "Genera modulistica": "Genera o firma un modulo" with the patient already chosen. */
class GeneraModulisticaPazienteTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Mail::fake();

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi', 'birth_date' => '1979-04-10', 'email' => 'luca@example.test']);
    }

    private function page()
    {
        return Livewire::test(ViewPatient::class, ['record' => $this->patient->getRouteKey()]);
    }

    #[Test]
    public function theModalListsMyFormsThenTheLibraryStandardWithThePreviewOfThePatient(): void
    {
        $mine = FormTemplate::create(['name' => 'test 1', 'content' => '<p>Testo</p>']);

        $page = $this->page()->mountAction('generateForms')->assertActionMounted('generateForms');
        $forms = $page->instance()->patientFormsList();

        $this->assertSame(["tpl:{$mine->id}", 'lib:bodywork_consent', 'lib:informed_consent', 'lib:gdpr'], array_column($forms, 'key'));
        $this->assertSame(['I tuoi moduli', 'Libreria Standard', 'Libreria Standard', 'Libreria Standard'], array_column($forms, 'group'));
        $this->assertSame(route('filament.gestionale.forms.preview', ['form' => 'lib:gdpr', 'patient' => $this->patient->id, 'signer' => 'patient', 'embed' => 1]), $forms[3]['url']);

        $html = view('filament.gestionale.patient-forms-picker', ['forms' => $forms])->render();
        foreach (['Cerca per nome', 'Precedente', 'Successiva', 'Genera', 'Firma', 'test 1'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Fisiodesk', $html);
    }

    #[Test]
    public function genera_opensTheGenerateModalWithThePatientChosen(): void
    {
        $this->page()
            ->mountAction('generateForms')
            ->call('openPatientForms', 'generate', ['lib:gdpr', 'lib:informed_consent'])
            ->assertActionMounted('generate')
            ->assertActionDataSet(['patient_id' => $this->patient->id, 'signer' => 'patient'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('PDF generato');
    }

    #[Test]
    public function firma_opensTheSignModalWithThePatientChosenAndSendsTheSelectedForms(): void
    {
        $this->page()
            ->mountAction('generateForms')
            ->call('openPatientForms', 'sign', ['lib:gdpr', 'lib:informed_consent'])
            ->assertActionMounted('signForms')
            ->assertActionDataSet(['patient_id' => $this->patient->id, 'signer' => 'patient', 'channel' => 'email'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Documenti inviati per email');

        $this->assertEqualsCanonicalizing(['lib:gdpr', 'lib:informed_consent'], array_column(SignatureRequest::sole()->forms, 'key'));
        Mail::assertSent(SignatureRequestMail::class, fn ($mail) => $mail->hasTo('luca@example.test'));
    }

    #[Test]
    public function withoutAFormSelectedNothingOpens(): void
    {
        $this->page()
            ->mountAction('generateForms')
            ->call('openPatientForms', 'sign', ['lib:sconosciuto'])
            ->assertNotified('Scegli almeno un modulo')
            ->assertActionMounted('generateForms');
    }

    #[Test]
    public function theEyeOpensThePreviewFilledWithThePatientsDataWithGeneraPdfAndFirma(): void
    {
        $page = $this->page()
            ->mountAction('generateForms')
            ->call('previewPatientForm', 'lib:gdpr')
            ->assertActionMounted('patientFormPreview')
            ->assertMountedActionModalSee(['Libreria Standard', 'GDPR - Consenso al trattamento dei dati personali e sensibili', 'Per Bianchi Luca', 'Genera PDF', 'Firma']);

        // The pdf.js viewer (no column of thumbnails), as wide as the modal, then the PDF it loads.
        $this->get(route('filament.gestionale.forms.preview', ['form' => 'lib:gdpr', 'patient' => $this->patient->id, 'signer' => 'patient', 'embed' => 1]))
            ->assertOk()
            ->assertSee('data-fit="width"', false)
            ->assertSee('data-src="'.e(route('filament.gestionale.forms.pdf', ['form' => 'lib:gdpr', 'patient' => $this->patient->id, 'signer' => 'patient'])).'"', false);
    }
}
