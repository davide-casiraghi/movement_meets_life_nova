<?php

namespace Tests\Feature\Gestionale;

use App\Services\Gestionale\BucketBackupFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

/** Laravel Cloud: the files of the buckets go in the encrypted backup too. */
class BucketBackupFilesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function theFilesOfTheBucketsGoInTheEncryptedBackup(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $private = Storage::fake('private');
        $public = Storage::fake('public');
        $backups = Storage::fake('backups-test');
        $password = str_repeat('p', 24);
        config([
            'backup.backup.bucket_files' => true,
            'backup.backup.password' => $password,
            'backup.backup.name' => 'Studio',
            'backup.backup.source.files.include' => [],
            'backup.backup.source.databases' => [],
            'backup.backup.destination.disks' => ['backups-test'],
        ]);

        $private->put('patient-attachments/1/referto.bin', 'cifrato');
        $private->put('signed-documents/2/consenso.bin', 'firmato');
        $private->put('accounting-exports/x.zip', 'export');   // kept 7 days: no
        $private->put('Studio/vecchio-backup.zip', 'backup');  // the backups: no
        $public->put('uploads/foto.jpg', str_repeat('i', 500));
        // An empty "folder" of the bucket and the state of "Backup now": not files to copy.
        $public->makeDirectory('vuota');
        $private->put('backup-requests/last.json', '{}');

        $this->assertSame(['path' => 'storage/app/public/uploads/foto.jpg', 'size' => 500], BucketBackupFiles::largest(1)[0]);

        $this->assertSame(0, Artisan::call('gestionale:backup'), Artisan::output());
        $this->assertDirectoryDoesNotExist(BucketBackupFiles::folder());

        $zips = array_values(array_filter($backups->allFiles(), fn (string $file) => str_ends_with($file, '.zip')));
        $this->assertCount(1, $zips);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($backups->path($zips[0])) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with($name, '/')) {
                continue;   // a folder
            }
            $names[] = $name;
            $this->assertNotSame(ZipArchive::EM_NONE, $zip->statIndex($i)['encryption_method'], $name);   // encrypted
        }
        sort($names);
        $this->assertSame(['private/patient-attachments/1/referto.bin', 'private/signed-documents/2/consenso.bin', 'public/uploads/foto.jpg'], $names);
        $zip->setPassword($password);
        $this->assertSame('cifrato', $zip->getFromName('private/patient-attachments/1/referto.bin'));
        $zip->close();
        File::deleteDirectory(BucketBackupFiles::folder());
    }

    #[Test]
    public function backupNowRunsInTheBackgroundOnLaravelCloud(): void
    {
        Storage::fake('private');
        config(['backup.backup.bucket_files' => true]);
        $this->seed();
        $this->authenticateAsSuperAdmin();

        // The button only asks for it: no backup in the web request.
        $this->post(route('databaseBackups.run'))
            ->assertRedirect(route('databaseBackups.index'))
            ->assertSessionHas('success', 'Backup avviato: parte entro un minuto e richiede qualche minuto. Ricarica la pagina per vederlo nella lista.');
        $this->assertTrue(\App\Services\Gestionale\BackupRequests::pending());
        $this->post(route('databaseBackups.run'))->assertSessionHas('success', 'Un backup è già in corso: ricarica la pagina tra qualche minuto.');

        // The scheduler runs it (here it fails: no password), and the page says so.
        config(['backup.backup.password' => null]);
        $this->artisan('gestionale:run-requested-backup')->assertFailed();
        $this->assertFalse(\App\Services\Gestionale\BackupRequests::pending());
        $this->assertFalse(\App\Services\Gestionale\BackupRequests::last()['ok']);
        $this->get(route('databaseBackups.index'))->assertSee('non è riuscito');

        // Nothing asked: nothing to do.
        $this->artisan('gestionale:run-requested-backup')->assertSuccessful();
    }
}
