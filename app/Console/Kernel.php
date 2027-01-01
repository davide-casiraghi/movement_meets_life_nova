<?php

namespace App\Console;

use App\Console\Commands\RunEncryptedBackup;
use App\Console\Commands\SendEmailsExpiringRepetitiveEvents;
use App\Models\AccessLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $logPath = storage_path('logs/schedule.log');

        $expiring = $schedule->command(SendEmailsExpiringRepetitiveEvents::class)
            ->daily()
            ->appendOutputTo($logPath);
        if (filled(config('mail.webmaster'))) {
            $expiring->emailOutputTo(config('mail.webmaster'));
        }

        $schedule->command('sitemap:generate')->daily();

        // The gestionale runs even while the public site is down for maintenance (php artisan down):
        // backups of the health data, reminders and scheduled messages must not stop.

        // Encrypted database backup every night, then retention clean-up and health check
        // (the monitor emails if the latest backup is older than one day).
        $schedule->command('gestionale:backup')->dailyAt(RunEncryptedBackup::NIGHTLY_AT)->evenInMaintenanceMode()->appendOutputTo($logPath);
        // Laravel Cloud may restart the server during the backup: tried again, only if it is missing, before the health check.
        $schedule->command('gestionale:backup --if-missing')->cron('30 3,5,7 * * *')->evenInMaintenanceMode()->appendOutputTo($logPath);
        $schedule->command('backup:clean')->dailyAt('03:15')->evenInMaintenanceMode()->appendOutputTo($logPath);
        $schedule->command('backup:monitor')->dailyAt('09:00')->evenInMaintenanceMode();
        // "Backup now" on Laravel Cloud: run in the background (too long for a web request).
        $schedule->command('gestionale:run-requested-backup')->everyMinute()->withoutOverlapping(240)->runInBackground()->evenInMaintenanceMode()->appendOutputTo($logPath);

        // withoutOverlapping(10): if the server stops during a task, its lock expires after 10 minutes (not 24 hours).
        // Notifications of the reminders of the panel (Reminders page).
        $schedule->command('gestionale:send-reminders')->everyMinute()->withoutOverlapping(10)->evenInMaintenanceMode();
        // Scheduled messages to the patients, by email (Reminders › Scheduled messages).
        $schedule->command('gestionale:send-scheduled-messages')->everyMinute()->withoutOverlapping(10)->evenInMaintenanceMode();
        // Automatic reminders of the appointments, a day before (patient page › Appuntamenti).
        $schedule->command('gestionale:send-appointment-reminders')->everyFifteenMinutes()->withoutOverlapping(10)->evenInMaintenanceMode();

        // Removes access log entries older than AccessLog::RETENTION_MONTHS.
        $schedule->command('model:prune', ['--model' => [AccessLog::class]])->monthly();
        // Removes the files of "Esporta documenti contabili" after AccountingExport::DAYS days.
        $schedule->command('model:prune', ['--model' => [\App\Models\AccountingExport::class]])->dailyAt('04:00')->evenInMaintenanceMode();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
