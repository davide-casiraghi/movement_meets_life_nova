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
}
