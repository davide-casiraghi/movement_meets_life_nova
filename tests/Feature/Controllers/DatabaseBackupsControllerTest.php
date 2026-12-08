<?php

namespace Tests\Feature\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DatabaseBackupsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        // The folder comes from config/backup.php (as written by spatie/laravel-backup), not from env():
        // with "php artisan config:cache" env() returns null and the list was empty.
        config(['backup.backup.name' => 'Studio', 'backup.backup.destination.disks' => ['local']]);
    }

    #[Test]
    public function itListsTheBackupsLatestFirst(): void
    {
        Storage::disk('local')->put('Studio/2026-12-01-02-30-00.zip', 'a');
        Storage::disk('local')->put('Studio/2026-12-03-02-30-00.zip', str_repeat('b', 264_817));
        Storage::disk('local')->put('Studio/notes.txt', 'x');
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.index'))
            ->assertOk()
            // With the size of each file.
            ->assertSeeInOrder(['2026-12-03-02-30-00.zip', '258,6 KB', '2026-12-01-02-30-00.zip', '1 B'])
            ->assertDontSee('notes.txt')
            ->assertDontSee('Nessun backup trovato.');

        $this->get(route('databaseBackups.download', '2026-12-03-02-30-00.zip'))->assertOk()->assertDownload('2026-12-03-02-30-00.zip');
    }

    #[Test]
    public function largeFilesShowsThe20LargestFilesOfTheBackup(): void
    {
        $root = storage_path('framework/testing/large-files');
        \Illuminate\Support\Facades\File::deleteDirectory($root);
        \Illuminate\Support\Facades\File::ensureDirectoryExists($root.'/allegati/sub');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($root.'/escluso');
        foreach (range(1, 22) as $n) {
            file_put_contents($root.'/allegati/file-'.$n.'.bin', str_repeat('x', $n * 1000));
        }
        file_put_contents($root.'/allegati/sub/enorme.pdf', str_repeat('x', 3_500_000));
        file_put_contents($root.'/escluso/fuori.zip', str_repeat('x', 9_000_000));
        config(['backup.backup.source.files.include' => [$root, storage_path('non-esiste')], 'backup.backup.source.files.exclude' => [$root.'/escluso']]);
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.index'))->assertOk()->assertSee(['Backup now', 'Large files'])->assertSee(route('databaseBackups.largeFiles'), false);

        $response = $this->get(route('databaseBackups.largeFiles'))->assertOk()
            ->assertSee(['Large files', 'Torna ai backup', 'Dove è usato', 'Dimensione', 'Non usato'])
            ->assertSeeInOrder(['large-files/allegati/sub/enorme.pdf', '3,3 MB', 'file-22.bin', '21,5 KB', 'file-21.bin'])
            ->assertDontSee('fuori.zip');
        // Outside storage/app/public (here a test folder): no icon to open it.
        $response->assertDontSee('Apri in una nuova finestra');
        // Only 20: the two smallest are not there.
        $response->assertSee('file-4.bin')->assertDontSee('file-3.bin')->assertDontSee('file-2.bin');

        \Illuminate\Support\Facades\File::deleteDirectory($root);
    }

    #[Test]
    public function largeFilesSaysWhereEachFileIsUsedWithTheLink(): void
    {
        $usage = app(\App\Services\BackupFileUsage::class);

        // An image put in the text of a post with the editor.
        $user = \App\Models\User::factory()->create();
        $post = \App\Models\Post::factory()->create(['user_id' => $user->id, 'category_id' => \App\Models\PostCategory::query()->value('id'), 'title' => 'Spalla congelata', 'body' => '<p><img src="/storage/uploads/spalla-ab12cd.jpg"></p>']);
        $this->assertSame([['label' => 'Articolo: Spalla congelata', 'url' => route('posts.edit', $post->id)]], $usage->usage('storage/app/public/uploads/spalla-ab12cd.jpg'));
        $this->assertSame([], $usage->usage('storage/app/public/uploads/mai-usata.jpg'));

        // The fixed images of the site.
        $this->assertSame([['label' => 'Pagine statiche del sito', 'url' => null]], $usage->usage('storage/app/public/static_pages/treatments/1.jpg'));

        // A file of a patient: the page of the patient (no name here).
        Storage::fake(\App\Models\PatientAttachment::DISK);
        $patient = \App\Models\Patient::factory()->create(['last_name' => 'Rossi']);
        $attachment = \App\Models\PatientAttachment::store($patient, \Illuminate\Http\UploadedFile::fake()->createWithContent('referto.pdf', 'pdf'));
        $found = $usage->usage('storage/app/'.$attachment->path);
        $this->assertSame('Allegato di un paziente', $found[0]['label']);
        $this->assertSame(\App\Filament\Resources\Patients\PatientResource::getUrl('view', ['record' => $patient->id, 'tab' => 'allegati'], panel: 'gestionale'), $found[0]['url']);
        $this->assertSame([], $usage->usage('storage/app/patient-attachments/non-esiste'));
    }

    #[Test]
    public function largeFilesOpensTheFilesOfTheSiteInANewWindow(): void
    {
        $root = storage_path('app/public/test-large-files');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($root);
        file_put_contents($root.'/foto grande.jpg', str_repeat('x', 5000));
        config(['backup.backup.source.files.include' => [$root], 'backup.backup.source.files.exclude' => []]);
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.largeFiles'))->assertOk()
            ->assertSee('href="'.e(Storage::disk('public')->url('test-large-files/foto grande.jpg')).'" target="_blank"', false)
            ->assertSee('Apri in una nuova finestra');

        \Illuminate\Support\Facades\File::deleteDirectory($root);
    }

    #[Test]
    public function largeFilesIsOnlyForTheSuperAdmin(): void
    {
        $this->get(route('databaseBackups.largeFiles'))->assertRedirect();
    }

    #[Test]
    public function itSaysWhenThereAreNoBackups(): void
    {
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.index'))->assertOk()->assertSee('Nessun backup trovato.');
    }

    #[Test]
    public function itDeletesOnlyBackupFiles(): void
    {
        Storage::disk('local')->put('Studio/2026-12-01-02-30-00.zip', 'a');
        Storage::disk('local')->put('secret.zip', 'x');
        $this->authenticateAsSuperAdmin();

        // No delete button on each row: only "Elimina selezionati".
        $this->get(route('databaseBackups.index'))->assertDontSee('>Delete<', false);
        $this->delete('/databaseBackups/2026-12-01-02-30-00.zip')->assertStatus(405);
        Storage::disk('local')->assertExists('Studio/2026-12-01-02-30-00.zip');

        // Outside the folder of the backups, or a file that does not exist: 404.
        $this->get('/databaseBackups/..%2Fsecret.zip')->assertNotFound();
        $this->get(route('databaseBackups.download', '2026-01-01-00-00-00.zip'))->assertNotFound();
        Storage::disk('local')->assertExists('secret.zip');
    }

    /** 85 backups: 2026-01-01 … 2026-03-26 (one a day). */
    private function makeBackups(int $count = 85): array
    {
        $names = [];
        for ($i = 0; $i < $count; $i++) {
            $names[] = $name = now()->setDate(2026, 1, 1)->addDays($i)->format('Y-m-d').'-02-30-00.zip';
            Storage::disk('local')->put("Studio/{$name}", 'x');
        }

        return array_reverse($names);
    }

    #[Test]
    public function itShows20PerPageOr40Or80WithCheckboxesAndSelectAll(): void
    {
        $names = $this->makeBackups();
        $this->authenticateAsSuperAdmin();

        $html = $this->get(route('databaseBackups.index'))->assertOk()
            ->assertSee(['Seleziona tutti quelli mostrati nella pagina', 'Elimina selezionati', 'Per pagina:'])
            ->assertSee($names[0])->assertSee($names[19])->assertDontSee($names[20])
            ->getContent();
        $this->assertSame(20, substr_count($html, 'name="files[]"'));
        $this->assertStringContainsString('form="backups-bulk-delete"', $html);
        $this->assertStringContainsString(route('databaseBackups.index', ['perPage' => 40]), $html);
        $this->assertStringContainsString(route('databaseBackups.index', ['perPage' => 80]), $html);

        $this->get(route('databaseBackups.index', ['page' => 2]))->assertSee($names[20])->assertDontSee($names[19]);

        $html = $this->get(route('databaseBackups.index', ['perPage' => 40]))->getContent();
        $this->assertSame(40, substr_count($html, 'name="files[]"'));
        // Page 2 keeps "per pagina".
        $this->assertStringContainsString('perPage=40&amp;page=2', $html);

        $html = $this->get(route('databaseBackups.index', ['perPage' => 80, 'page' => 2]))->getContent();
        $this->assertSame(5, substr_count($html, 'name="files[]"'));

        // Any other value: 20.
        $html = $this->get(route('databaseBackups.index', ['perPage' => 1000]))->getContent();
        $this->assertSame(20, substr_count($html, 'name="files[]"'));
    }

    #[Test]
    public function itDeletesTheSelectedBackups(): void
    {
        $names = $this->makeBackups(25);
        $this->authenticateAsSuperAdmin();

        $this->delete(route('databaseBackups.destroyMany'), ['files' => [$names[0], $names[3]], 'page' => 2, 'perPage' => 20])
            ->assertRedirect(route('databaseBackups.index', ['page' => 2, 'perPage' => 20]))
            ->assertSessionHas('success', '2 backup eliminati.');
        Storage::disk('local')->assertMissing("Studio/{$names[0]}");
        Storage::disk('local')->assertMissing("Studio/{$names[3]}");
        Storage::disk('local')->assertExists("Studio/{$names[1]}");
        $this->get(route('databaseBackups.index'))->assertSee('2 backup eliminati.');

        // Nothing selected.
        $this->from(route('databaseBackups.index'))->delete(route('databaseBackups.destroyMany'), [])
            ->assertSessionHasErrors('files');
        $this->assertCount(23, Storage::disk('local')->files('Studio'));

        // A file outside the backups: 404, nothing deleted.
        Storage::disk('local')->put('secret.zip', 'x');
        $this->delete(route('databaseBackups.destroyMany'), ['files' => ['../secret.zip']])->assertNotFound();
        Storage::disk('local')->assertExists('secret.zip');
    }

    #[Test]
    public function onlyTheSuperAdminCanDelete(): void
    {
        $names = $this->makeBackups(1);
        $this->actingAs(\App\Models\User::factory()->create());

        $this->delete(route('databaseBackups.destroyMany'), ['files' => $names])->assertForbidden();
        Storage::disk('local')->assertExists("Studio/{$names[0]}");
    }

    #[Test]
    public function backupNowRunsTheEncryptedBackup(): void
    {
        $this->authenticateAsSuperAdmin();

        // The button at the top right, posting to databaseBackups.run.
        $html = $this->get(route('databaseBackups.index'))->getContent();
        $this->assertMatchesRegularExpression('#<div class="float-right">\s*\{?\{?-?-?.*?<form action="'.preg_quote(route('databaseBackups.run'), '#').'" method="POST"#s', $html);
        $this->assertStringContainsString('Backup now', $html);

        Artisan::shouldReceive('call')->once()->with('gestionale:backup')->andReturn(0);
        $this->post(route('databaseBackups.run'))
            ->assertRedirect(route('databaseBackups.index'))
            ->assertSessionHas('success', 'Backup completato.');
    }

    #[Test]
    public function backupNowSaysWhenItFails(): void
    {
        $this->authenticateAsSuperAdmin();

        // E.g. without BACKUP_ARCHIVE_PASSWORD: gestionale:backup refuses to run.
        Artisan::shouldReceive('call')->once()->with('gestionale:backup')->andReturn(1);
        Artisan::shouldReceive('output')->andReturn("BACKUP_ARCHIVE_PASSWORD mancante o più corta di 20 caratteri: backup non eseguito.\n");
        $this->post(route('databaseBackups.run'))
            ->assertSessionHas('error', 'Backup non riuscito: BACKUP_ARCHIVE_PASSWORD mancante o più corta di 20 caratteri: backup non eseguito.');
    }

    #[Test]
    public function onlyTheSuperAdminCanRunABackup(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());
        Artisan::shouldReceive('call')->never();

        $this->post(route('databaseBackups.run'))->assertForbidden();
    }

    #[Test]
    public function theSubtitleSaysWhatTheBackupsContain(): void
    {
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.index'))->assertSee('I backup comprendono il database, gli allegati caricati nelle schede dei pazienti, i documenti firmati dai pazienti, i PDF delle fatture passive e le immagini del sito: intro image, immagini nei testi di post e articoli, immagini degli eventi, foto dei testimonial, avatar, bandiere e immagini delle pagine statiche.');
    }

    #[Test]
    public function backupEmailsOnlyWhenSomethingFails(): void
    {
        $channels = config('backup.notifications.notifications');

        foreach (['BackupHasFailedNotification', 'UnhealthyBackupWasFoundNotification', 'CleanupHasFailedNotification'] as $failure) {
            $this->assertSame(['mail'], $channels["Spatie\\Backup\\Notifications\\Notifications\\{$failure}"], $failure);
        }
        foreach (['BackupWasSuccessfulNotification', 'HealthyBackupWasFoundNotification', 'CleanupWasSuccessfulNotification'] as $success) {
            $this->assertSame([], $channels["Spatie\\Backup\\Notifications\\Notifications\\{$success}"], $success);
        }
    }
}
