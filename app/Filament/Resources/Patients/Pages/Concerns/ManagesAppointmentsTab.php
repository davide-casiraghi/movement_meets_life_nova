<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Filament\Support\FormHelpers;
use App\Mail\TreatmentNoteMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\SessionPackage;
use App\Models\SessionPackageItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;

/**
 * "Appuntamenti" tab of the patient page: the patient's appointments (upcoming and
 * past, with "Pagato"), the WhatsApp reminder, the print-out and the "Pacchetti".
 */
trait ManagesAppointmentsTab
{
    /** "appointments" or "packages". */
    #[Url(as: 'sezione')]
    public string $appointmentsTab = 'appointments';

    /** The "Nuovo pacchetto" dialog: null (closed), "search" or "form". */
    public ?string $packageStep = null;

    public string $packageSearch = '';

    /** @var array{name: string, items: list<array{service_id: ?string, sessions: ?string, price: ?string}>} */
    public array $packageForm = ['name' => '', 'items' => []];

    public function updatedAppointmentsTab(): void
    {
        if (! in_array($this->appointmentsTab, ['appointments', 'packages'], true)) {
            $this->appointmentsTab = 'appointments';
        }
    }

    private function patientAppointments(): Builder
    {
        abort_unless(auth()->user()->can('viewAny', Appointment::class), 403);

        return Appointment::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->where('type', AppointmentType::Work->value)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->with('packageItem.package');
    }

    public function upcomingAppointments(): Collection
    {
        return $this->patientAppointments()->where('starts_at', '>', now())->orderBy('starts_at')->get();
    }

    public function pastAppointments(): Collection
    {
        return $this->patientAppointments()->where('starts_at', '<=', now())->orderByDesc('starts_at')->get();
    }

    /** "N sedute da pagare": as in "Contabilità › Sedute da saldare". */
    public function unpaidSessionsCount(): int
    {
        return Appointment::query()->toSettle()->where('patient_id', $this->getRecord()->getKey())->where('paid', false)->count();
    }

    public function setAppointmentPaid(int $appointmentId, bool $paid): void
    {
        $appointment = Appointment::query()->toSettle()->where('patient_id', $this->getRecord()->getKey())->findOrFail($appointmentId);
        abort_unless(auth()->user()->can('update', $appointment), 403);

        $appointment->update(['paid' => $paid]);

        Notification::make()->title($paid ? 'Seduta segnata come pagata' : 'Seduta segnata come non pagata')->success()->send();
    }

    /** The patient's mobile number for wa.me (Italian numbers without prefix get +39). */
    public function whatsappNumber(): ?string
    {
        return $this->getRecord()->whatsappNumber();
    }

    public const REMINDER_MESSAGE_MAX = 4000;

    public const REMINDER_SUBJECT_MAX = 150;

    /**
     * "Reminder": the recap of the appointments ("next" or "all") proposed in the window, to be
     * changed before sending, with the subject of the email. Null without appointments to send.
     *
     * @return array{message: string, subject: string}|null
     */
    public function appointmentsReminderMessage(string $which): ?array
    {
        abort_unless(in_array($which, ['next', 'all'], true), 404);
        $appointments = $which === 'all'
            ? $this->patientAppointments()->orderBy('starts_at')->get()
            : $this->upcomingAppointments();

        if ($appointments->isEmpty()) {
            return null;
        }

        $timezone = config('gestionale.timezone');
        $lines = $appointments->map(function (Appointment $appointment) use ($timezone) {
            $start = $appointment->starts_at->setTimezone($timezone)->locale('it');

            // Only date, time and address: never what the therapy is for (notifications show on a locked screen).
            $where = filled($appointment->address) ? ', in '.trim((string) $appointment->address) : '';

            return '• '.$start->translatedFormat('l j F Y').' alle '.$start->format('H:i').$where;
        });
        $studioAddress = \App\Services\Gestionale\FormDocuments::studioAddress();
        $patient = $this->getRecord();
        // A minor or a patient with a legal representative: to the representative.
        $toRepresentative = $patient->remindsRepresentative();
        $parent = $toRepresentative ? ($patient->reminderContact('email') ?? $patient->reminderContact('whatsapp')) : null;
        $whose = $toRepresentative ? 'di '.$patient->first_name : '';

        return [
            'message' => 'Gentile '.($parent['name'] ?? $patient->first_name).', '
                .($toRepresentative
                    ? ($which === 'all' ? "ecco gli appuntamenti {$whose}:" : "le ricordo i prossimi appuntamenti {$whose}:")
                    : ($which === 'all' ? 'ecco i suoi appuntamenti:' : 'le ricordo i suoi prossimi appuntamenti:'))
                ."\n".$lines->implode("\n")
                .($studioAddress !== '' ? "\n\nIndirizzo dello studio: ".$studioAddress : ''),
            'subject' => $toRepresentative
                ? ($which === 'all' ? "Gli appuntamenti {$whose}" : "Promemoria dei prossimi appuntamenti {$whose}")
                : ($which === 'all' ? 'I suoi appuntamenti' : 'Promemoria dei suoi prossimi appuntamenti'),
        ];
    }

    /**
     * Sends the message written in the "Reminder" window: by email right away (returns ''), on
     * WhatsApp returns the wa.me address with the text ready (sent from WhatsApp by the
     * physiotherapist). Null when it was not sent. It takes the appointments outside the app: logged.
     */
    public function sendAppointmentsReminder(string $which, string $channel, string $message, ?string $subject = null): ?string
    {
        abort_unless(in_array($which, ['next', 'all'], true), 404);
        $patient = $this->getRecord();
        $message = trim(str_replace("\r\n", "\n", $message));

        // The patient, or the legal representative (minors, patients with a representative).
        $to = in_array($channel, ['email', 'whatsapp'], true) ? $patient->reminderContact($channel) : null;
        $who = $patient->remindsRepresentative() ? 'Il rappresentante legale' : 'Il paziente';

        $problem = match (true) {
            ! in_array($channel, ['email', 'whatsapp'], true) => 'Scegli email o WhatsApp',
            $channel === 'email' && $to === null => $who.' non ha un indirizzo email',
            $channel === 'whatsapp' && $to === null => $who.' non ha un cellulare valido',
            $message === '' => 'Scrivi il messaggio',
            mb_strlen($message) > self::REMINDER_MESSAGE_MAX => 'Il messaggio può avere al massimo '.self::REMINDER_MESSAGE_MAX.' caratteri',
            $channel === 'email' && trim((string) $subject) === '' => 'Scrivi l’oggetto dell’email',
            $channel === 'email' && mb_strlen((string) $subject) > self::REMINDER_SUBJECT_MAX => 'L’oggetto può avere al massimo '.self::REMINDER_SUBJECT_MAX.' caratteri',
            default => null,
        };

        if ($problem) {
            Notification::make()->title($problem)->danger()->send();

            return null;
        }

        $appointments = ['appointments' => $which === 'all' ? 'tutti' : 'prossimi'];

        if ($channel === 'whatsapp') {
            AccessLog::record('whatsapp_reminder', $patient, $appointments);

            return 'https://wa.me/'.$to['whatsapp'].'?text='.rawurlencode($message);
        }

        try {
            Mail::to($to['email'])->send(new TreatmentNoteMail(trim((string) $subject), $message));
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

            return null;
        }

        AccessLog::record('email_reminder', $patient, $appointments);
        Notification::make()->title('Reminder inviato per email a '.$to['email'])->success()->send();

        return '';
    }

    /** "Attiva reminder automatici un giorno prima": by email (gestionale:send-appointment-reminders). */
    public function setAutoReminders(bool $active): void
    {
        $patient = $this->getRecord();
        abort_unless(auth()->user()->can('update', $patient), 403);

        if ($active && ! $patient->canGetReminders()) {
            $this->warnNoReminderChannel((string) $patient->reminder_channel);

            return;
        }

        if ($active && ! $patient->hasConsent(\App\Models\ConsentType::APPOINTMENT_REMINDERS)) {
            Notification::make()->title('Manca il consenso «Promemoria appuntamenti»')
                ->body('Il paziente lo sceglie quando firma il modulo GDPR, oppure lo registri nel tab Consensi.')->warning()->send();

            return;
        }

        $patient->update(['auto_reminders' => $active]);
        Notification::make()->title($active ? 'Reminder automatici attivati' : 'Reminder automatici disattivati')
            ->body($active ? 'Il paziente riceverà un messaggio '.($patient->reminder_channel === 'whatsapp' ? 'WhatsApp' : 'email').' il giorno prima di ogni appuntamento.' : null)->success()->send();
    }

    /** Email or WhatsApp for the automatic reminders. */
    public function setReminderChannel(string $channel): void
    {
        $patient = $this->getRecord();
        abort_unless(auth()->user()->can('update', $patient), 403);
        abort_unless(array_key_exists($channel, \App\Models\Patient::REMINDER_CHANNELS), 422);

        if (! $patient->canGetReminders($channel)) {
            $this->warnNoReminderChannel($channel);

            return;
        }

        $patient->update(['reminder_channel' => $channel]);
        Notification::make()->title('Reminder automatici: '.\App\Models\Patient::REMINDER_CHANNELS[$channel])->success()->send();
    }

    private function warnNoReminderChannel(string $channel): void
    {
        $patient = $this->getRecord();
        [$title, $body] = match (true) {
            $channel === 'whatsapp' && ! \App\Services\Gestionale\WhatsAppCloud::configured() => ['WhatsApp non è ancora attivo', 'Servono account WhatsApp Business Platform e modello di messaggio approvato da Meta, da inserire sul server.'],
            $channel === 'whatsapp' && $patient->remindsRepresentative() && ! \App\Services\Gestionale\WhatsAppCloud::configured(true) => ['WhatsApp ai rappresentanti legali non è ancora attivo', 'Serve il modello di messaggio per i rappresentanti legali, da inserire sul server.'],
            $channel === 'whatsapp' && $patient->remindsRepresentative() => ['Il rappresentante legale non ha un numero di cellulare valido', 'I reminder vanno al rappresentante legale. Aggiungi il suo cellulare nei rappresentanti legali.'],
            $channel === 'whatsapp' => ['Il paziente non ha un numero di cellulare valido', 'Aggiungilo nei dati del paziente per i reminder su WhatsApp.'],
            $patient->remindsRepresentative() => ['Il rappresentante legale non ha un indirizzo email', 'I reminder vanno al rappresentante legale. Aggiungi la sua email nei rappresentanti legali.'],
            default => ['Il paziente non ha un indirizzo email', 'Aggiungilo nei dati del paziente per attivare i reminder automatici.'],
        };
        Notification::make()->title($title)->body($body)->warning()->send();
    }

    public function printAppointmentsUrl(): string
    {
        return route('filament.gestionale.patient-appointments.print', ['patient' => $this->getRecord()->getKey()]);
    }

    // ---- Pacchetti -------------------------------------------------------------------

    public function sessionPackages(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', SessionPackage::class), 403);

        return SessionPackage::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->with(['items.appointments'])
            ->latest()->latest('id')
            ->get();
    }

    /** Appointments of the patient that can count as a session of the package. */
    public function packageCandidates(SessionPackage $package): Collection
    {
        $items = $package->items->filter(fn (SessionPackageItem $item) => $item->toSchedule() > 0);

        if ($items->isEmpty()) {
            return collect();
        }

        return $this->patientAppointments()
            ->whereNull('session_package_item_id')
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (Appointment $appointment) => $items->contains(fn (SessionPackageItem $item) => $item->matches($appointment)))
            ->values();
    }

    public function linkAppointment(int $packageId, int $appointmentId): void
    {
        $package = $this->ownPackage($packageId);
        $appointment = $this->patientAppointments()->whereNull('session_package_item_id')->findOrFail($appointmentId);
        abort_unless(auth()->user()->can('update', $appointment), 403);

        $item = $package->items->first(fn (SessionPackageItem $item) => $item->toSchedule() > 0 && $item->matches($appointment));
        abort_unless($item, 422);

        $appointment->update(['session_package_item_id' => $item->id]);
        Notification::make()->title('Seduta aggiunta al pacchetto')->success()->send();
    }

    public function unlinkAppointment(int $appointmentId): void
    {
        $appointment = $this->patientAppointments()->whereNotNull('session_package_item_id')->findOrFail($appointmentId);
        abort_unless(auth()->user()->can('update', $appointment), 403);

        $appointment->update(['session_package_item_id' => null]);
        Notification::make()->title('Seduta tolta dal pacchetto')->success()->send();
    }

    private function ownPackage(int $packageId): SessionPackage
    {
        $package = SessionPackage::query()->where('patient_id', $this->getRecord()->getKey())->with('items.appointments')->findOrFail($packageId);
        abort_unless(auth()->user()->can('update', $package), 403);

        return $package;
    }

    public function deletePackageAction(): Action
    {
        return Action::make('deletePackage')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Eliminare «'.SessionPackage::find($arguments['package'] ?? null)?->name.'»?')
            ->modalDescription('Gli appuntamenti restano in calendario: non contano più come sedute del pacchetto.')
            ->modalSubmitActionLabel('Elimina')
            ->color('danger')
            ->action(function (array $arguments): void {
                $package = $this->ownPackage((int) ($arguments['package'] ?? 0));
                abort_unless(auth()->user()->can('delete', $package), 403);

                $package->delete();
                Notification::make()->title('Pacchetto eliminato')->success()->send();
            });
    }

    // ---- "Nuovo pacchetto" ----------------------------------------------------------

    public function openPackage(): void
    {
        abort_unless(auth()->user()->can('create', SessionPackage::class), 403);

        $this->resetValidation();
        $this->packageSearch = '';
        $this->packageForm = ['name' => '', 'items' => []];
        $this->packageStep = 'search';
    }

    public function closePackage(): void
    {
        $this->packageStep = null;
    }

    /** Services of the price list matching what is typed. */
    public function packageServices(): Collection
    {
        return Service::query()->active()
            ->when(filled($this->packageSearch), fn (Builder $query) => $query->where('name', 'like', '%'.trim($this->packageSearch).'%'))
            ->orderBy('name')
            ->limit(8)
            ->get();
    }

    /** All the active services, for the "Trattamento" selects. */
    public function packageServiceOptions(): Collection
    {
        return Service::query()->active()->orderBy('name')->get(['id', 'name', 'price']);
    }

    /** From the search: a service of the price list, a new name, or nothing ("Crea da zero"). */
    public function startPackage(?int $serviceId = null, bool $useSearch = false): void
    {
        $service = $serviceId ? Service::query()->active()->findOrFail($serviceId) : null;

        $this->packageForm = [
            'name' => $service?->name ?? ($useSearch ? trim($this->packageSearch) : ''),
            'items' => [$this->packageRow($service)],
        ];
        $this->packageStep = 'form';
    }

    public function packageBack(): void
    {
        $this->resetValidation();
        $this->packageStep = 'search';
    }

    public function addPackageItem(): void
    {
        $this->packageForm['items'][] = $this->packageRow(null);
    }

    public function removePackageItem(int $index): void
    {
        unset($this->packageForm['items'][$index]);
        $this->packageForm['items'] = array_values($this->packageForm['items']);

        if ($this->packageForm['items'] === []) {
            $this->addPackageItem();
        }
    }

    /** Choosing a treatment brings its price list price. */
    public function updatedPackageForm(mixed $value, string $key): void
    {
        if (preg_match('/^items\.(\d+)\.service_id$/', $key, $match)) {
            $service = Service::find($value);
            $this->packageForm['items'][(int) $match[1]]['price'] = $service ? FormHelpers::formatPrice($service->price) : null;
        }
    }

    /** @return array{service_id: ?string, sessions: ?string, price: ?string} */
    private function packageRow(?Service $service): array
    {
        return [
            'service_id' => $service ? (string) $service->id : null,
            'sessions' => null,
            'price' => $service ? FormHelpers::formatPrice($service->price) : null,
        ];
    }

    private static function number(mixed $value): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (float) $value : null;
    }

    /** Totals of the dialog and what is still missing ("Manca il nome"...). */
    public function packageDraft(): array
    {
        $rows = collect($this->packageForm['items'])->map(function (array $row) {
            $sessions = self::number($row['sessions'] ?? null);
            $price = self::number($row['price'] ?? null);

            return [
                'sessions' => $sessions !== null && $sessions >= 1 && floor($sessions) == $sessions ? (int) $sessions : null,
                'price' => $price !== null && $price >= 0 ? $price : null,
                'service' => filled($row['service_id'] ?? null),
            ];
        });

        $missing = match (true) {
            mb_strlen(trim($this->packageForm['name'])) < 2 => 'Manca il nome',
            $rows->contains(fn (array $row) => ! $row['service']) => 'Manca il trattamento',
            $rows->contains(fn (array $row) => $row['sessions'] === null) => 'Mancano le sedute',
            $rows->contains(fn (array $row) => $row['price'] === null) => 'Manca il prezzo',
            default => null,
        };

        return [
            'rows' => $rows->map(fn (array $row) => $row['sessions'] !== null && $row['price'] !== null ? $row['sessions'] * $row['price'] : null)->all(),
            'sessions' => (int) $rows->sum(fn (array $row) => $row['sessions'] ?? 0),
            'total' => (float) $rows->sum(fn (array $row) => ($row['sessions'] ?? 0) * ($row['price'] ?? 0)),
            'missing' => $missing,
        ];
    }

    public function createPackage(): void
    {
        abort_unless(auth()->user()->can('create', SessionPackage::class), 403);

        $form = $this->packageForm;
        $form['items'] = array_map(fn (array $row) => [
            ...$row,
            'sessions' => self::number($row['sessions'] ?? null),
            'price' => self::number($row['price'] ?? null),
        ], $form['items']);

        Validator::make($form, [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.sessions' => ['required', 'integer', 'min:1', 'max:200'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:100000'],
        ], [], [
            'name' => 'nome',
            'items.*.service_id' => 'trattamento',
            'items.*.sessions' => 'sedute',
            'items.*.price' => 'prezzo a seduta',
        ])->validate();

        $services = Service::query()->whereIn('id', array_column($form['items'], 'service_id'))->get()->keyBy('id');

        DB::transaction(function () use ($form, $services) {
            $package = SessionPackage::create(['patient_id' => $this->getRecord()->getKey(), 'name' => trim($form['name'])]);

            foreach ($form['items'] as $position => $row) {
                $package->items()->create([
                    'service_id' => (int) $row['service_id'],
                    'service_name' => $services->get((int) $row['service_id'])->name,
                    'sessions' => (int) $row['sessions'],
                    'unit_price' => round((float) $row['price'], 2),
                    'position' => $position,
                ]);
            }
        });

        $this->packageStep = null;
        Notification::make()->title('Pacchetto creato')->success()->send();
    }
}
