<?php

namespace App\Console\Commands;

use App\Models\PatientAttachment;
use App\Repositories\DatabaseBackupRepository;
use App\Services\Gestionale\BackupRequests;
use App\Services\Gestionale\BucketBackupFiles;
use Illuminate\Console\Command;

/**
 * Runs the database backup only if the archive will be encrypted.
 * spatie/laravel-backup silently writes an unencrypted zip when no password is set:
 * with health data in the database that must never happen.
 */
class RunEncryptedBackup extends Command
{
    protected $signature = 'gestionale:backup
        {--if-missing : Solo se manca il backup di questa notte (es. il server si è riavviato durante il backup)}';

    /** Every night at this time (UTC, config app.timezone). */
    public const NIGHTLY_AT = '02:30';

    protected $description = 'Backup cifrato (AES-256) del database, degli allegati dei pazienti e delle immagini del sito (su Laravel Cloud copiati dai bucket). Si rifiuta di partire senza BACKUP_ARCHIVE_PASSWORD.';

    public function handle(DatabaseBackupRepository $backups): int
    {
        if ($this->option('if-missing')) {
            // The names of the backups are their date and time (e.g. 2026-12-31-02-30-32.zip).
            $latest = $backups->getAll()[0] ?? '';
            if ($latest >= today()->setTimeFromTimeString(self::NIGHTLY_AT)->format('Y-m-d-H-i-s')
                || (BackupRequests::inBackground() && BackupRequests::pending())) {
                return self::SUCCESS;
            }
            $this->warn('Il backup di questa notte manca: nuovo tentativo.');
        }

        $password = (string) config('backup.backup.password');

        if (strlen($password) < 20) {
            $this->error('BACKUP_ARCHIVE_PASSWORD mancante o più corta di 20 caratteri: backup non eseguito.');
            report(new \RuntimeException('Encrypted backup not run: BACKUP_ARCHIVE_PASSWORD missing or too short.'));

            return self::FAILURE;
        }

        if (in_array(config('backup.backup.encryption'), [null, false], true)) {
            $this->error('La cifratura dei backup è disattivata in config/backup.php: backup non eseguito.');

            return self::FAILURE;
        }

        // The database, the attachments of the patients and the images of the website
        // (config backup.backup.source.files.include).
        PatientAttachment::disk()->makeDirectory(PatientAttachment::FOLDER);
        \App\Models\SupplierInvoice::disk()->makeDirectory(\App\Models\SupplierInvoice::FOLDER);
        \App\Models\SignedDocument::disk()->makeDirectory(\App\Models\SignedDocument::FOLDER);

        if (! BucketBackupFiles::enabled()) {
            return $this->call('backup:run');
        }

        // Laravel Cloud: the files of the buckets, copied to the server for the zip.
        try {
            $copied = BucketBackupFiles::copy();
            $this->info("File dei bucket copiati per il backup: {$copied['files']}.");
            $folders = array_map(fn (string $disk) => BucketBackupFiles::folder().'/'.$disk, BucketBackupFiles::DISKS);
            config([
                'backup.backup.source.files.include' => $folders,
                'backup.backup.source.files.relative_path' => BucketBackupFiles::folder(),
            ]);

            // --config: read the configuration again (the command got it when the console started).
            return $this->call('backup:run', ['--config' => 'backup']);
        } catch (\Throwable $e) {
            $this->error('Backup non eseguito: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        } finally {
            BucketBackupFiles::clean();
        }
    }
}
