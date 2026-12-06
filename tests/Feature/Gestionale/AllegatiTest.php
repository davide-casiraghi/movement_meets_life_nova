<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AllegatiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Storage::fake(PatientAttachment::DISK);

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
    }

    private function page(Patient $patient)
    {
        return Livewire::withQueryParams(['tab' => 'allegati'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);
    }

    #[Test]
    public function theTabHasTheUploadBox(): void
    {
        $this->page(Patient::factory()->create())
            ->assertSee(['Allegati', 'Carica e gestisci gli allegati dei tuoi pazienti', 'Clicca per caricare un allegato', 'PNG, JPG, PDF fino a 5MB'])
            ->assertDontSee('Under construction');
    }

    #[Test]
    public function theFilesChosenAreShownWithTheirNameAndStoredOnlyWithCarica(): void
    {
        $patient = Patient::factory()->create();
        $pdf = UploadedFile::fake()->createWithContent('LEFS scala funzionale arto inferiore.pdf', '%PDF-1.4 contenuto del referto');

        $page = $this->page($patient)
            ->set('attachmentUploads', [$pdf])
            ->assertHasNoErrors()
            ->assertSet('attachmentNames', ['LEFS scala funzionale arto inferiore.pdf'])
            ->assertSee(['1 file selezionati', 'Carica', 'Annulla'])
            ->assertSee("Per modificare il nome dell'allegato, clicca sul nome del file.", false)
            // Instead of the upload box, and nothing stored yet.
            ->assertDontSee('Clicca per caricare un allegato');
        $this->assertSame(0, PatientAttachment::count());

        // The name changed (without the extension: it is added).
        $page->set('attachmentNames.0', 'Referto RX ginocchio')
            ->call('saveAttachmentUploads')
            ->assertHasNoErrors()
            ->assertNotified('Allegato caricato')
            ->assertSet('attachmentUploads', [])
            ->assertSee(['Clicca per caricare un allegato', 'Referto RX ginocchio.pdf', 'Caricato da te', 'Scarica', 'Cancella allegato']);

        $attachment = PatientAttachment::sole();
        $this->assertSame('Referto RX ginocchio.pdf', $attachment->original_name);
        $this->assertSame($patient->id, $attachment->patient_id);
        $this->assertStringStartsWith(PatientAttachment::FOLDER.'/', $attachment->path);
        // Encrypted on the disk and in the database (the name).
        $stored = Storage::disk(PatientAttachment::DISK)->get($attachment->path);
        $this->assertStringNotContainsString('contenuto del referto', $stored);
        $this->assertSame('%PDF-1.4 contenuto del referto', Crypt::decrypt($stored));
        $this->assertStringNotContainsString('ginocchio', (string) \DB::table('patient_attachments')->value('original_name'));
        $this->assertTrue(AccessLog::where(['event' => 'created', 'subject_type' => $attachment->getMorphClass(), 'subject_id' => $attachment->id])->exists());

        // "Scarica": the decrypted file, in the access log.
        $page->call('downloadAttachment', $attachment->id)->assertFileDownloaded('Referto RX ginocchio.pdf', '%PDF-1.4 contenuto del referto');
        $this->assertTrue(AccessLog::where(['event' => 'viewed', 'subject_type' => $attachment->getMorphClass(), 'subject_id' => $attachment->id, 'user_id' => $this->user->id])->exists());

        // "Cancella allegato": the row and the file.
        $page->call('deleteAttachment', $attachment->id)->assertNotified('Allegato cancellato')->assertDontSee('Referto RX ginocchio.pdf');
        $this->assertModelMissing($attachment);
        Storage::disk(PatientAttachment::DISK)->assertMissing($attachment->path);
        $this->assertTrue(AccessLog::where(['event' => 'force_deleted', 'subject_type' => $attachment->getMorphClass(), 'subject_id' => $attachment->id])->exists());
    }

    #[Test]
    public function severalFilesTheBinAndAnnulla(): void
    {
        $patient = Patient::factory()->create();

        $page = $this->page($patient)
            ->set('attachmentUploads', [
                UploadedFile::fake()->image('foto ginocchio.jpg'),
                UploadedFile::fake()->createWithContent('referto.pdf', 'pdf'),
                UploadedFile::fake()->image('schiena.png'),
            ])
            ->assertSee(['3 file selezionati', 'foto ginocchio.jpg', 'referto.pdf', 'schiena.png'])
            // The bin: not stored.
            ->call('removeAttachmentUpload', 1)
            ->assertSet('attachmentNames', ['foto ginocchio.jpg', 'schiena.png'])
            ->assertSee('2 file selezionati')
            ->call('saveAttachmentUploads')
            ->assertNotified('2 allegati caricati');
        $this->assertEqualsCanonicalizing(['foto ginocchio.jpg', 'schiena.png'], PatientAttachment::all()->pluck('original_name')->all());

        // "Annulla": nothing stored.
        $page->set('attachmentUploads', [UploadedFile::fake()->image('altra.jpg')])
            ->call('cancelAttachmentUploads')
            ->assertSet('attachmentUploads', [])
            ->assertSee('Clicca per caricare un allegato');
        $this->assertSame(2, PatientAttachment::count());
    }

    #[Test]
    public function onlyPngJpgAndPdfUpTo5Mb(): void
    {
        $patient = Patient::factory()->create();

        $this->page($patient)
            ->set('attachmentUploads', [
                UploadedFile::fake()->create('documento.docx', 10),
                UploadedFile::fake()->create('grande.pdf', PatientAttachment::MAX_KB + 1, 'application/pdf'),
                UploadedFile::fake()->image('foto.jpg'),
            ])
            ->assertSee(['documento.docx: puoi caricare solo file PNG, JPG o PDF.', 'grande.pdf: il file può essere al massimo di 5MB.', '1 file selezionati'])
            ->assertSet('attachmentNames', ['foto.jpg'])
            ->call('saveAttachmentUploads');

        $this->assertSame(['foto.jpg'], PatientAttachment::all()->pluck('original_name')->all());
    }

    #[Test]
    public function theAttachmentsOfAnotherPatientAreNotReachable(): void
    {
        $patient = Patient::factory()->create();
        $other = PatientAttachment::store(Patient::factory()->create(), UploadedFile::fake()->createWithContent('altro.pdf', 'altro'));

        $this->page($patient)
            ->assertDontSee('altro.pdf')
            ->call('downloadAttachment', $other->id)->assertStatus(404)
            ->call('deleteAttachment', $other->id)->assertStatus(404);
        $this->assertModelExists($other);
    }

    #[Test]
    public function deletingThePatientForGoodDeletesTheFiles(): void
    {
        $patient = Patient::factory()->create();
        $attachment = PatientAttachment::store($patient, UploadedFile::fake()->createWithContent('a.pdf', 'a'));

        $patient->delete();
        Storage::disk(PatientAttachment::DISK)->assertExists($attachment->path);

        $patient->forceDelete();
        Storage::disk(PatientAttachment::DISK)->assertMissing($attachment->path);
        $this->assertModelMissing($attachment);
    }

    #[Test]
    public function theNightlyBackupIncludesTheAttachments(): void
    {
        $this->assertSame([storage_path('app/'.PatientAttachment::FOLDER), storage_path('app/supplier-invoices'), storage_path('app/signed-documents'), storage_path('app/public')], config('backup.backup.source.files.include'));
        // The images of the website: media library (intro images) and editor uploads, both on the disk "public".
        $this->assertSame('public', config('media-library.disk_name', 'public'));
        $this->assertSame(storage_path('app/public'), config('filesystems.disks.public.root'));
    }
}
