<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\ConsentType;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\PatientEvaluation;
use App\Models\Scales\RolandMorrisResult;
use App\Models\SignedDocument;
use App\Models\TreatmentNote;
use App\Models\User;
use App\Services\Gestionale\DocumentSigning;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Scheda paziente, menu ⋮: "Stampa cartella" and "Elimina dati paziente" (GDPR erasure). */
class CartellaEdEliminazioneTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Storage::fake('private');

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
    }

    #[Test]
    public function theRecordIsPrintedWithEvaluationsScalesAndTreatmentDiaryOldestFirst(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi']);
        $this->travelTo(now()->subDays(10));
        PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Valutazione iniziale spalla', 'content' => '<p>Dolore alla spalla destra</p>', 'created_by' => $this->user->id]);
        $this->travelBack();
        RolandMorrisResult::create(['patient_id' => $patient->id, 'filled_by' => 'therapist', 'notes' => 'Migliorato', 'created_by' => $this->user->id]);
        TreatmentNote::create(['patient_id' => $patient->id, 'number' => 2, 'treated_on' => '2026-12-03', 'body' => '<p>Seconda seduta: esercizi</p>', 'created_by' => $this->user->id]);
        TreatmentNote::create(['patient_id' => $patient->id, 'number' => 1, 'treated_on' => '2026-12-01', 'body' => '<p>Prima seduta: terapia manuale</p>', 'created_by' => $this->user->id]);
        // Another patient's data are not in the print-out.
        TreatmentNote::create(['patient_id' => Patient::factory()->create()->id, 'number' => 1, 'treated_on' => '2026-12-01', 'body' => '<p>Di un altro paziente</p>']);

        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertActionVisible('printRecord')
            ->assertActionHasUrl('printRecord', route('filament.gestionale.patient-record.print', ['patient' => $patient->id]))
            ->assertActionShouldOpenUrlInNewTab('printRecord');

        $this->get(route('filament.gestionale.patient-record.print', ['patient' => $patient->id]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeInOrder(['Cartella di Rossi Mario', 'Valutazioni (2)', 'Valutazione iniziale spalla', 'Dolore alla spalla destra', 'Roland', 'Migliorato', 'Diario trattamenti (2)', '#1', 'Prima seduta: terapia manuale', '#2', 'Seconda seduta: esercizi'])
            ->assertDontSee('Di un altro paziente')
            ->assertDontSee('Salva osservazioni');

        $this->assertDatabaseHas('access_logs', ['event' => 'record_printed', 'subject_id' => $patient->id]);
    }

    #[Test]
    public function onlyPhysiotherapistsPrintTheRecord(): void
    {
        $patient = Patient::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('filament.gestionale.patient-record.print', ['patient' => $patient->id]))->assertForbidden();
    }

    #[Test]
    public function erasingThePatientDeletesAllTheirDataButKeepsTheInvoices(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi']);
        $invoice = Invoice::create(['type' => 'health', 'payment_method' => 'cash', 'tax_regime' => 'RF19', 'customer' => ['name' => 'Bianchi Luca'], 'patient_id' => $patient->id, 'number' => 7, 'year' => 2026, 'issued_on' => '2026-11-20', 'total' => 50, 'paid' => true]);
        $evaluation = PatientEvaluation::create(['patient_id' => $patient->id, 'title' => 'Valutazione', 'content' => '<p>x</p>']);
        $note = TreatmentNote::create(['patient_id' => $patient->id, 'number' => 1, 'treated_on' => '2026-12-01', 'body' => '<p>x</p>']);
        $scale = RolandMorrisResult::create(['patient_id' => $patient->id, 'filled_by' => 'therapist']);
        $appointment = Appointment::factory()->create(['patient_id' => $patient->id]);
        $attachment = PatientAttachment::store($patient, UploadedFile::fake()->createWithContent('referto.pdf', '%PDF-1.4 referto'));
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $image = imagecreatetruecolor(300, 100);
        imageline($image, 10, 50, 290, 50, imagecolorallocate($image, 255, 255, 255));
        ob_start();
        imagepng($image);
        $signed = DocumentSigning::sign($patient, ['lib:gdpr'], 'patient', [$privacy->id => true], 'data:image/png;base64,'.base64_encode(ob_get_clean()));
        $other = Patient::factory()->create();

        $page = Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertActionVisible('erasePatientData')
            ->callAction('erasePatientData', ['confirmation' => 'Rossi Mario'])
            ->assertHasActionErrors(['confirmation']);
        $this->assertModelExists($patient);

        // The name, without minding upper / lower case and spaces around.
        $page->setActionData(['confirmation' => ' bianchi luca '])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Dati del paziente eliminati')
            ->assertRedirect(\App\Filament\Resources\Patients\PatientResource::getUrl('index'));

        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);
        foreach ([$evaluation, $note, $scale, $attachment, $signed] as $model) {
            $this->assertModelMissing($model);
        }
        $this->assertDatabaseMissing('appointments', ['id' => $appointment->id]);
        $this->assertSame(0, $patient->consents()->count());
        Storage::disk('private')->assertMissing($attachment->path);
        Storage::disk('private')->assertMissing($signed->pdf_path);
        $this->assertModelExists($other);

        // The invoice stays, with the customer of when it was issued.
        $invoice->refresh();
        $this->assertNull($invoice->patient_id);
        $this->assertSame('Bianchi Luca', $invoice->customer['name']);

        // The access log keeps that it happened (only ids, no data).
        $log = AccessLog::where('event', 'patient_erased')->sole();
        $this->assertSame($patient->id, $log->subject_id);
        $this->assertSame(['invoices_kept' => 1], $log->properties);
    }
}
