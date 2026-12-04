<?php

namespace Tests\Feature\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
        Storage::disk('local')->put('Studio/2026-12-03-02-30-00.zip', 'b');
        Storage::disk('local')->put('Studio/notes.txt', 'x');
        $this->authenticateAsSuperAdmin();

        $this->get(route('databaseBackups.index'))
            ->assertOk()
            ->assertSeeInOrder(['2026-12-03-02-30-00.zip', '2026-12-01-02-30-00.zip'])
            ->assertDontSee('notes.txt')
            ->assertDontSee('Nessun backup trovato.');

        $this->get(route('databaseBackups.download', '2026-12-03-02-30-00.zip'))->assertOk()->assertDownload('2026-12-03-02-30-00.zip');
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

        $this->delete(route('databaseBackups.destroy', '2026-12-01-02-30-00.zip'))->assertRedirect(route('databaseBackups.index'));
        Storage::disk('local')->assertMissing('Studio/2026-12-01-02-30-00.zip');

        // Outside the folder of the backups, or a file that does not exist: 404.
        $this->get('/databaseBackups/..%2Fsecret.zip')->assertNotFound();
        $this->delete('/databaseBackups/..%2Fsecret.zip')->assertNotFound();
        $this->get(route('databaseBackups.download', '2026-01-01-00-00-00.zip'))->assertNotFound();
        Storage::disk('local')->assertExists('secret.zip');
    }
}
