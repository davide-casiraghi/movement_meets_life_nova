<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Http\Controllers\StopRemindersController;
use App\Mail\AppointmentReminderMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\ConsentType;
use App\Services\Gestionale\FormDocuments;
use App\Services\Gestionale\WhatsAppCloud;
use App\Support\Gestionale\Studio;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Attiva reminder automatici" (patient page, Appuntamenti): an email to the patient before each
 * appointment (every 15 minutes, from the scheduler), at the time of sendAt(): two days before at
 * 18:00, so that there is time to cancel 24 hours before (cancellation policy in the message); on
 * Saturday at 10:00 for one on Monday or Tuesday (no messages on Sunday). One booked after that time gets it right away, but only between 8:00 and 20:00 out of
 * lunch time (else the next good moment), and none when it starts within HOURS_BEFORE_MIN hours.
 * Only scheduled or confirmed sessions of patients with the option, an email and the consent
 * "Promemoria appuntamenti" (given when signing, turns the option on); one per
 * appointment, again if it is moved. Only to the patient, or to the legal representative of a minor
 * or of a patient who has one (another relative needs the explicit consent), with only date, time
 * and address.
 */
class SendAppointmentReminders extends Command
{
    protected $signature = 'gestionale:send-appointment-reminders';

    protected $description = 'Send the reminders of the appointments (email or WhatsApp) to the patients who asked for them';

    public const HOURS_BEFORE_MIN = 2;

    /** Explained by the "i" next to the option (patient page, Appuntamenti). */
    public const INFO = [
        'Quando: due giorni prima alle 18:00, così il paziente ha tempo di disdire entro 24 ore; il sabato alle 10:00 per gli appuntamenti del lunedì e del martedì. Per i minorenni e per chi ha un rappresentante legale vanno al rappresentante (es. il genitore).',
        'Serve il consenso «Promemoria appuntamenti», che il paziente sceglie quando firma (lo attiva da solo).',
        'Canale: email, gratuita; oppure WhatsApp (WhatsApp Business Platform), circa 0,025 € a messaggio: 40 messaggi ≈ 1 €.',
    ];

    /** INFO for the tooltip: one line each, the consent underlined. */
    public static function infoHtml(): string
    {
        [$when, $consent, $channel] = array_map('e', self::INFO);

        return $when.'<br><br><u>'.$consent.'</u><br><br>'.$channel
            .(WhatsAppCloud::configured() ? '' : '<br>'.e('WhatsApp non è ancora attivo: servono account WhatsApp Business Platform e modello di messaggio approvato da Meta, da inserire sul server.'));
    }

    /** When the reminder of an appointment starting at $start (practice time zone) goes out. */
    public static function sendAt(CarbonInterface $start): CarbonImmutable
    {
        $start = CarbonImmutable::instance($start);

        // Monday and Tuesday: on Saturday morning (no messages on Sunday).
        if ($start->isMonday() || $start->isTuesday()) {
            return $start->previous(CarbonInterface::SATURDAY)->setTime(10, 0);
        }

        return $start->subDays(2)->setTime(18, 0);
    }

    /** A late reminder goes out only at a good time for a work message: 8-13 and 14-20. */
    public static function goodTime(CarbonInterface $now): bool
    {
        return $now->hour >= 8 && $now->hour < 20 && $now->hour !== 13;
    }

    public function handle(): int
    {
        $tz = config('gestionale.timezone');
        $now = CarbonImmutable::now($tz);
        $studio = (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
        $replyTo = (string) (Studio::config()['email'] ?? '');
        $phone = (string) (Studio::config()['phone'] ?? '');
        $sent = 0;

        Appointment::query()
            ->whereNull('reminder_sent_at')
            ->where('type', AppointmentType::Work->value)
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            // Tuesday's go out on Saturday morning: up to 4 days ahead.
            ->whereBetween('starts_at', [$now->addHours(self::HOURS_BEFORE_MIN)->utc(), $now->addDays(4)->utc()])
            ->whereHas('patient', fn ($query) => $query->whereNull('deleted_at')->where('auto_reminders', true))
            ->with('patient')
            ->get()
            // Reachable on the channel chosen, with the consent "Promemoria appuntamenti" in force.
            ->filter(fn (Appointment $appointment) => $appointment->patient->canGetReminders()
                && $appointment->patient->hasConsent(ConsentType::APPOINTMENT_REMINDERS))
            ->sortBy('starts_at')
            ->each(function (Appointment $appointment) use ($now, $tz, $studio, $replyTo, $phone, &$sent): void {
                $start = $appointment->starts_at->copy()->setTimezone($tz);
                $due = self::sendAt($start);

                // Not yet; or late (booked after its time): only at a good time.
                if ($now->lt($due) || ($now->gte($due->addMinutes(15)) && ! self::goodTime($now))) {
                    return;
                }

                $patient = $appointment->patient;
                $channel = $patient->reminder_channel === 'whatsapp' ? 'whatsapp' : 'email';
                // The patient, or the legal representative (minors, patients with a representative).
                $to = $patient->reminderContact($channel);
                $viaRepresentative = $to['representative'];
                $when = self::when($start, $now);
                $where = self::address($appointment);

                try {
                    if ($channel === 'whatsapp') {
                        // Template: "Gentile {{1}}, le ricordiamo il suo appuntamento di {{2}}, in {{3}}. Se non può venire, ci avvisi al {{4}}.
                        // Le disdette con meno di 24 ore di preavviso comportano l'addebito di metà della seduta. Per non ricevere più
                        // promemoria: {{5}}". To the legal representative: "Gentile {{1}}, le ricordiamo l'appuntamento di {{2}}: {{3}},
                        // in {{4}}. Se non può venire, ci avvisi al {{5}}. Le disdette… seduta. Per non ricevere più promemoria: {{6}}"
                        WhatsAppCloud::sendTemplate((string) $to['whatsapp'], (string) WhatsAppCloud::reminderTemplate($viaRepresentative), [
                            $to['name'], ...($viaRepresentative ? [(string) $patient->first_name] : []), $when, $where ?: $studio, $phone ?: $studio,
                            StopRemindersController::url($patient),
                        ]);
                    } else {
                        Mail::to($to['email'])->send(new AppointmentReminderMail(
                            $to['name'], $studio, $when, $where, $start, $replyTo,
                            StopRemindersController::url($patient), $viaRepresentative ? (string) $patient->first_name : '',
                        ));
                    }
                } catch (Throwable $e) {
                    // Tried again at the next run.
                    report($e);

                    return;
                }

                $appointment->forceFill(['reminder_sent_at' => now()])->saveQuietly();
                AccessLog::record('appointment_reminder_sent', $patient, ['appointment' => $appointment->id, 'channel' => $channel, 'to' => $viaRepresentative ? 'representative' : 'patient']);
                $sent++;
            });

        $this->info("Appointment reminders: {$sent} inviati.");

        return self::SUCCESS;
    }

    /** Where: the address of the appointment (home visit), else where the patients are received. Never the title (what the therapy is for). */
    public static function address(Appointment $appointment): string
    {
        return filled($appointment->address) ? trim((string) $appointment->address) : FormDocuments::visitAddress();
    }

    /** "domani, venerdì 11 dicembre, alle 09:30" ("oggi", "domani" or only the day). */
    public static function when(CarbonInterface $start, CarbonInterface $now): string
    {
        $start = CarbonImmutable::instance($start)->locale('it');
        $day = match (true) {
            $start->isSameDay($now) => 'oggi, ',
            $start->isSameDay($now->copy()->addDay()) => 'domani, ',
            default => '',
        };

        return $day.$start->translatedFormat('l j F').', alle '.$start->format('H:i');
    }
}
