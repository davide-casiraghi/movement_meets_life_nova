<?php

namespace App\Console\Commands;

use App\Http\Controllers\ReminderDoneController;
use App\Mail\ReminderMail;
use App\Models\Reminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the notifications of the reminders that are due (every minute, from the scheduler):
 * by email to the owner; WhatsApp is not sent yet (no provider connected). Then the next
 * notification is set from "Notifica ogni", until the reminder is marked "Fatto".
 */
class SendReminders extends Command
{
    protected $signature = 'gestionale:send-reminders';

    protected $description = 'Send the notifications of the reminders that are due';

    public function handle(): int
    {
        $now = CarbonImmutable::now();
        $tz = config('gestionale.timezone');
        $sent = 0;

        Reminder::query()->due($now)->with('user')->orderBy('next_notification_at')->each(function (Reminder $reminder) use ($now, $tz, &$sent): void {
            if (in_array('email', $reminder->channels ?? [], true) && filled($reminder->user?->email)) {
                try {
                    Mail::to($reminder->user->email)->send(new ReminderMail(
                        $reminder,
                        ucfirst($reminder->remind_at->copy()->setTimezone($tz)->locale('it')->isoFormat('dddd D MMMM YYYY, HH:mm')),
                        // "Segna come fatto": signed link, works without logging in.
                        ReminderDoneController::url($reminder),
                    ));
                    $sent++;
                } catch (Throwable $e) {
                    // Tried again at the next run.
                    report($e);

                    return;
                }
            }
            // WhatsApp: not sent yet (to connect to a provider, e.g. Meta Cloud API or Twilio).

            $reminder->markNotified($now);
        });

        $this->info("Reminders: {$sent} email inviate.");

        return self::SUCCESS;
    }
}
