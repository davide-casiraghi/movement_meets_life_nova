<?php

namespace App\Services\Gestionale;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ContactPreference;
use App\Mail\OnlineBookingConfirmationMail;
use App\Mail\OnlineBookingMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\Service;
use App\Models\User;
use App\Support\Gestionale\Studio;
use App\Support\Site;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Online booking of the website ("Prenota un trattamento").
 *
 * The free hours are those of the professional's working hours not taken by
 * their calendar, whole hours only, from min_notice_hours to days_ahead.
 * A booking creates (or finds) the patient, the appointment in the calendar and
 * the "Autovalutazione pre-visita" among the patient's evaluations, then
 * notifies the practice and sends a confirmation to the patient, by email
 * (without any health data).
 */
class OnlineBooking
{
    public const EVALUATION_TITLE = 'Autovalutazione pre-visita';

    public const SOURCE = 'online_booking';

    public static function config(string $key): mixed
    {
        return config("gestionale.online_booking.$key");
    }

    public function professional(): ?User
    {
        $email = self::config('professional_email');

        return $email
            ? User::healthProfessionals()->where('email', $email)->first()
            : User::role(User::PHYSIOTHERAPIST_ROLE)->orderBy('id')->first();
    }

    public function professionalName(): string
    {
        return $this->professional()?->getFilamentName() ?? (string) Studio::config()['practitioner'];
    }

    private function timezone(): string
    {
        return config('gestionale.timezone');
    }

    /** First moment that can be booked. */
    public function earliest(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->addHours((int) self::config('min_notice_hours'));
    }

    public function lastDay(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->startOfDay()->addDays((int) self::config('days_ahead'));
    }

    /**
     * Free start times between two days (Rome time), grouped by day.
     *
     * @return array<string, list<string>> "2026-12-10" => ["10:00", "11:00"]
     */
    public function freeSlots(CarbonImmutable $from, CarbonImmutable $to, ?int $duration = null): array
    {
        $professional = $this->professional();
        $from = $from->setTimezone($this->timezone())->startOfDay();
        $to = $to->setTimezone($this->timezone())->startOfDay()->min($this->lastDay());

        if (! $professional || $to->lt($from)) {
            return [];
        }

        return (new AvailabilityFinder)
            ->find(
                durationMinutes: $duration ?? (int) self::config('duration_minutes'),
                professionalIds: [$professional->id],
                fromDay: $from,
                days: (int) $from->diffInDays($to) + 1,
                now: $this->earliest(),
                stepMinutes: 60,
                afterEvents: false,
            )
            ->groupBy(fn (array $slot) => $slot['start']->format('Y-m-d'))
            ->map(fn ($slots) => $slots->map(fn (array $slot) => $slot['start']->format('H:i'))->values()->all())
            ->all();
    }

    /** @return list<string> free times of a day */
    public function slotsOn(string $date, ?int $duration = null): array
    {
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->timezone());

        return $this->freeSlots($day, $day, $duration)[$date] ?? [];
    }

    public function isFree(string $date, string $time, int $duration): bool
    {
        return in_array($time, $this->slotsOn($date, $duration), true);
    }

    /**
     * The active services marked "Visibile" in the Listino prezzi, of the website of the page.
     * Until the physiotherapy website is launched, movementmeetslife.com offers them all.
     */
    private static function bookableServices(): Builder
    {
        return Service::query()->active()->visibleInBooking()
            ->when(Site::launched() || Site::isFisio(), fn (Builder $query) => $query->forBookingSite(Site::current()));
    }

    /** Minutes of a bookable service; the default session when none is chosen. */
    public static function durationOf(int|string|null $serviceId): int
    {
        $service = filled($serviceId) ? self::bookableServices()->find($serviceId) : null;

        return $service?->duration_minutes ?: (int) self::config('duration_minutes');
    }

    /** @return array<int, string> id => "Massaggio - 60 min - 40,00 €" */
    public static function serviceOptions(): array
    {
        return self::bookableServices()->orderBy('name')->get()
            ->mapWithKeys(fn (Service $s) => [$s->id => $s->name.($s->duration_minutes ? ' - '.$s->duration_minutes.' min' : '').((float) $s->price > 0 ? ' - '.number_format((float) $s->price, 2, ',', '.').' €' : '')])
            ->all();
    }

    /**
     * Saves the booking. $data: first_name, last_name, email, phone, service_id,
     * main_complaint, main_intensity, secondary_complaint, secondary_intensity,
     * question, contact_preference, date, time.
     */
    public function book(array $data): Appointment
    {
        $professional = $this->professional();
        $service = filled($data['service_id'] ?? null) ? self::bookableServices()->find($data['service_id']) : null;
        $duration = $service?->duration_minutes ?: (int) self::config('duration_minutes');
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time'], $this->timezone());
        $preference = ContactPreference::tryFrom((string) ($data['contact_preference'] ?? ''));

        $appointment = DB::transaction(function () use ($data, $professional, $service, $duration, $start, $preference) {
            $patient = $this->findOrCreatePatient($data, $preference);

            $appointment = Appointment::create([
                'type' => AppointmentType::Work,
                'status' => AppointmentStatus::Scheduled,
                'patient_id' => $patient->id,
                'service_id' => $service?->id,
                'user_id' => $professional?->id,
                'source' => self::SOURCE,
                'title' => $service?->name ?? (string) self::config('title'),
                'price' => $service?->price,
                'starts_at' => $start->utc(),
                'ends_at' => $start->addMinutes($duration)->utc(),
                'notes' => trim('Prenotato online.'.(filled($data['question'] ?? null) ? "\nDomanda del paziente: ".trim($data['question']) : '')),
            ]);

            PatientEvaluation::create([
                'patient_id' => $patient->id,
                'title' => self::EVALUATION_TITLE,
                'source' => self::SOURCE,
                'content' => $this->evaluationHtml($data),
                'created_by' => $professional?->id,
            ]);

            AccessLog::record('online_booking', $patient, ['consent' => 'health_data_for_booking']);

            return $appointment;
        });

        $this->notify($appointment->load('patient', 'service'), $preference);
        $this->confirm($appointment);

        return $appointment;
    }

    /**
     * An existing patient is used only when email, first and last name all match;
     * otherwise a new one is created. Existing data is never overwritten.
     */
    private function findOrCreatePatient(array $data, ?ContactPreference $preference): Patient
    {
        $email = mb_strtolower(trim($data['email']));
        $first = trim($data['first_name']);
        $last = trim($data['last_name']);

        $patient = Patient::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->get()
            ->first(fn (Patient $p) => mb_strtolower(trim((string) $p->first_name)) === mb_strtolower($first)
                && mb_strtolower(trim((string) $p->last_name)) === mb_strtolower($last));

        if ($patient) {
            $missing = array_filter([
                'mobile' => blank($patient->mobile) && filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                'contact_preference' => $patient->contact_preference === null ? $preference : null,
            ]);

            if ($missing !== []) {
                $patient->update($missing);
            }

            return $patient;
        }

        return Patient::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'mobile' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'contact_preference' => $preference,
        ]);
    }

    private function evaluationHtml(array $data): string
    {
        $tz = $this->timezone();
        $complaint = function (string $title, ?string $text, mixed $intensity): string {
            $html = '<h3>'.e($title).'</h3>';
            $html .= '<p>'.(filled($text) ? nl2br(e(trim($text))) : '<em>Non indicato</em>').'</p>';
            $html .= '<p><strong>Intensità (da 1 Lieve a 5 Forte):</strong> '.(filled($intensity) ? e((string) $intensity).'/5' : 'non indicata').'</p>';

            return $html;
        };

        return '<p><em>Compilata dal paziente con la prenotazione online del '.e(now($tz)->format('d/m/Y H:i')).'.</em></p>'
            .$complaint('Disturbo principale', $data['main_complaint'] ?? null, $data['main_intensity'] ?? null)
            .$complaint('Disturbo secondario', $data['secondary_complaint'] ?? null, $data['secondary_intensity'] ?? null)
            .'<p><em>Consenso al trattamento dei dati relativi alla salute per la valutazione della richiesta: dato online.</em></p>';
    }

    private function notify(Appointment $appointment, ?ContactPreference $preference): void
    {
        $to = self::config('notify_email') ?: (Studio::config()['email'] ?: $this->professional()?->email);

        if (! $to) {
            return;
        }

        try {
            Mail::to($to)->send(new OnlineBookingMail($appointment, $preference?->getLabel()));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Confirmation to the patient, in the language of the page: Italian or English. */
    private function confirm(Appointment $appointment): void
    {
        $to = $appointment->patient?->email;

        if (! $to) {
            return;
        }

        try {
            Mail::to($to)
                ->locale(app()->getLocale() === 'en' ? 'en' : 'it')
                ->send(new OnlineBookingConfirmationMail($appointment, (string) (Studio::config()['email'] ?: $this->professional()?->email)));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
