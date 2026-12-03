<?php

namespace App\Console\Commands;

use App\Mail\ScheduledMessageMail;
use App\Models\ScheduledMessage;
use App\Support\Gestionale\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends by email the scheduled messages to the patients whose time has come (every minute, from
 * the scheduler). WhatsApp messages are not sent here: no provider is connected yet.
 */
class SendScheduledMessages extends Command
{
    protected $signature = 'gestionale:send-scheduled-messages';

    protected $description = 'Send by email the scheduled messages to the patients that are due';

    public function handle(): int
    {
        $studio = (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
        $sent = 0;

        ScheduledMessage::query()->dueEmails(CarbonImmutable::now())->with('patient')->orderBy('send_at')->each(function (ScheduledMessage $message) use ($studio, &$sent): void {
            $patient = $message->patient;
            if ($patient === null || $patient->trashed() || blank($patient->email)) {
                $message->update(['failed_at' => now(), 'error' => 'Il paziente non ha un indirizzo email']);

                return;
            }

            try {
                Mail::to($patient->email)->send(new ScheduledMessageMail((string) $patient->first_name, $studio, $message->body, $message->subject));
            } catch (Throwable $e) {
                // Tried again at the next run.
                report($e);

                return;
            }

            $message->update(['sent_at' => now()]);
            $sent++;
        });

        $this->info("Scheduled messages: {$sent} email inviate.");

        return self::SUCCESS;
    }
}
