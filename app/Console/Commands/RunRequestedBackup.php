<?php

namespace App\Console\Commands;

use App\Services\Gestionale\BackupRequests;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/** Runs the backup asked with "Backup now" (Laravel Cloud), every minute from the scheduler. */
class RunRequestedBackup extends Command
{
    protected $signature = 'gestionale:run-requested-backup';

    protected $description = 'Esegue il backup chiesto con "Backup now" (in background, su Laravel Cloud)';

    public function handle(): int
    {
        if (! BackupRequests::requested()) {
            return self::SUCCESS;
        }

        BackupRequests::start();
        try {
            $buffer = new \Symfony\Component\Console\Output\BufferedOutput;
            $ok = Artisan::call('gestionale:backup', [], $buffer) === 0;
            $output = $buffer->fetch();
        } catch (Throwable $e) {
            report($e);
            $ok = false;
            $output = $e->getMessage();
        }
        BackupRequests::finish($ok, $output);
        $this->line($ok ? 'Backup completato.' : 'Backup non riuscito.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
