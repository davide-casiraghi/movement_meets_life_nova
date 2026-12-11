<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Models\ConsentType;
use App\Models\Patient;
use App\Models\SignedDocument;
use App\Models\User;
use App\Services\Gestionale\DocumentSigning;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Scheda paziente > Consensi > firma elettronica semplice (FES) dei documenti della Modulistica. */
class FirmaElettronicaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Storage::fake(SignedDocument::DISK);

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
    }

    private function page(Patient $patient)
    {
        return Livewire::withQueryParams(['tab' => 'consensi'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);
    }

    /** A signature drawn on the screen: a PNG with a line. */
    private static function signature(): string
    {
        $image = imagecreatetruecolor(900, 300);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        imagesavealpha($image, true);
        imagesetthickness($image, 3);
        imageline($image, 100, 200, 700, 120, imagecolorallocate($image, 17, 24, 39));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    #[Test]
    public function aPatientSignsTheFormsInThePracticeAndTheConsentsAreUpdated(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1980-05-02']);
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $informed = ConsentType::where('key', 'informed_consent')->firstOrFail();
        $marketing = ConsentType::where('key', 'marketing')->firstOrFail();
        $reminders = ConsentType::where('key', ConsentType::APPOINTMENT_REMINDERS)->firstOrFail();
        // Marketing given before: refused in the signed document, so revoked.
        $patient->consents()->create(['consent_type_id' => $marketing->id, 'granted_at' => now()->subMonth()]);

        $this->page($patient)
            ->assertSee(['Firma elettronica', 'Firma il primo documento', 'Informazioni sulla firma elettronica'])
            ->mountAction('signatureInfo')
            ->assertActionMounted('signatureInfo')
            ->unmountAction()
            ->mountAction('signDocument')
            ->assertActionMounted('signDocument')
            ->setActionData([
                'forms' => ['lib:gdpr', 'lib:informed_consent'],
                'signer' => 'patient',
                "consent_{$privacy->id}" => 'granted',
                "consent_{$informed->id}" => 'granted',
                "consent_{$marketing->id}" => 'denied',
                "consent_{$reminders->id}" => 'denied',
                'signature' => self::signature(),
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Documento firmato')
            ->assertSee(['Documenti firmati', 'Firmato da Rossi Mario', 'Scarica PDF', 'Firma un documento'])
            ->assertDontSee(['Firma il primo documento', 'Consensi obbligatori mancanti']);

        $document = SignedDocument::sole();
        $this->assertSame($patient->id, $document->patient_id);
        $this->assertSame('Rossi Mario', $document->signer_name);
        $this->assertSame(['lib:gdpr', 'lib:informed_consent'], array_column($document->forms, 'key'));
        $this->assertSame($this->user->id, $document->created_by);
        $this->assertSame(64, strlen($document->content_hash));

        // The PDF: encrypted on the disk, its SHA-256 in the database, the last page with the summary.
        $stored = Storage::disk(SignedDocument::DISK)->get($document->pdf_path);
        $this->assertStringNotContainsString('%PDF', $stored);
        $pdf = Crypt::decrypt($stored);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(hash('sha256', $pdf), $document->pdf_hash);
        $this->assertSame(strlen($pdf), $document->pdf_size);

        // The consents of the tab: given, and marketing revoked; all pointing to the document.
        $consents = $patient->consents()->get()->keyBy('consent_type_id');
        $this->assertTrue($consents[$privacy->id]->isGranted());
        $this->assertTrue($consents[$informed->id]->isGranted());
        $this->assertTrue($consents[$marketing->id]->isRevoked());
        $this->assertSame([$document->id], $consents->pluck('signed_document_id')->unique()->values()->all());

        $this->assertDatabaseHas('access_logs', ['event' => 'document_signed', 'subject_id' => $patient->id]);

        // "Scarica PDF": the decrypted PDF, written in the access log.
        $this->page($patient)
            ->call('downloadSignedDocument', $document->id)
            ->assertFileDownloaded('documenti-firmati-rossi-mario-'.now(config('gestionale.timezone'))->format('Y-m-d').'.pdf');
        $this->assertDatabaseHas('access_logs', ['event' => 'viewed', 'subject_type' => $document->getMorphClass(), 'subject_id' => $document->id]);
    }

    #[Test]
    public function theSummaryPageOfThePdfHasTheDataOfTheSignature(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Anna', 'last_name' => 'Bianchi']);
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();

        $document = DocumentSigning::sign($patient, ['lib:gdpr'], 'patient', [$privacy->id => true], self::signature());

        $html = view('pdf.forms', [
            'documents' => [['name' => 'GDPR', 'html' => '<p>Testo</p>']],
            'signer' => 'Anna Bianchi',
            'signature' => ['image' => 'AAAA', 'date' => '06/12/2026', 'summary' => ['Firmatario' => 'Anna Bianchi', 'Impronta del testo firmato (SHA-256)' => $document->content_hash]],
        ])->render();

        $this->assertStringContainsString('Letto, confermato e sottoscritto il 06/12/2026', $html);
        $this->assertStringContainsString('<img src="data:image/png;base64,AAAA"', $html);
        $this->assertStringContainsString('Riepilogo della firma elettronica', $html);
        $this->assertStringContainsString($document->content_hash, $html);

        // "Informazioni sulla firma elettronica": FES now, FEA later, the providers.
        $info = view('filament.gestionale.signature-info')->render();
        foreach (['firma elettronica semplice (FES)', 'firma elettronica avanzata (FEA)', 'Yousign', 'Namirial', 'InfoCert', 'firma elettronica qualificata (FEQ)'] as $needle) {
            $this->assertStringContainsString($needle, $info);
        }

        // The text read before signing: the forms filled with the patient's data.
        $text = view('filament.gestionale.sign-documents-text', ['documents' => \App\Services\Gestionale\FormDocuments::filled(['lib:gdpr'], $patient, null)])->render();
        $this->assertStringContainsString('GDPR - Consenso al trattamento dei dati personali e sensibili', $text);
        $this->assertStringContainsString('Bianchi Anna', $text);
    }

    #[Test]
    public function withoutSignatureOrConsentChoicesNothingIsSigned(): void
    {
        $patient = Patient::factory()->create();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();

        $this->page($patient)
            ->callAction('signDocument', [
                'forms' => ['lib:gdpr'],
                'signer' => 'patient',
                "consent_{$privacy->id}" => 'granted',
                'signature' => 'data:image/png;base64,'.base64_encode('non è un png'),
            ])
            ->assertHasActionErrors(['signature'])
            ->assertHasNoActionErrors(['forms', 'signer', "consent_{$privacy->id}"]);

        $this->assertSame(0, SignedDocument::count());
        $this->assertNull(DocumentSigning::signaturePng(null));
        $this->assertNull(DocumentSigning::signaturePng('data:image/jpeg;base64,AAAA'));
        $this->assertNotNull(DocumentSigning::signaturePng(self::signature()));
    }

    #[Test]
    public function aLegalRepresentativeSignsForThePatient(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Verdi']);
        $representative = $patient->representatives()->create(['role' => 'parent', 'first_name' => 'Paola', 'last_name' => 'Verdi', 'fiscal_code' => 'X1']);
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();

        $document = DocumentSigning::sign($patient, ['lib:gdpr'], "rep:{$representative->id}", [$privacy->id => true], self::signature());

        $this->assertSame("rep:{$representative->id}", $document->signer);
        $this->assertStringStartsWith('Paola Verdi, ', $document->signer_name);
        $this->assertStringEndsWith(' di Verdi Luca', $document->signer_name);
    }

    #[Test]
    public function signedDocumentsCannotBeChangedOrDeletedAndGoOnlyWithThePatientDeletedForGood(): void
    {
        $patient = Patient::factory()->create();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $document = DocumentSigning::sign($patient, ['lib:gdpr'], 'patient', [$privacy->id => true], self::signature());

        $this->assertTrue($this->user->can('view', $document));
        $this->assertFalse($this->user->can('update', $document));
        $this->assertFalse($this->user->can('delete', $document));
        $this->assertSame([storage_path('app/patient-attachments'), storage_path('app/supplier-invoices'), storage_path('app/'.SignedDocument::FOLDER), storage_path('app/public')], config('backup.backup.source.files.include'));

        $patient->forceDelete();

        $this->assertSame(0, SignedDocument::count());
        Storage::disk(SignedDocument::DISK)->assertMissing($document->pdf_path);
    }
}
