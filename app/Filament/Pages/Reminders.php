<?php

namespace App\Filament\Pages;

use App\Enums\ReminderRepeat;
use App\Models\Patient;
use App\Models\Reminder;
use App\Models\ScheduledMessage;
use App\Support\Gestionale\Studio;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;

/**
 * "Reminders" and "Scheduled messages", in two tabs. Reminders: the personal reminders of the
 * user in a calendar (title, description, time, notification by email or WhatsApp, "Fatto",
 * "Notifica ogni" until done); sent by gestionale:send-reminders. Scheduled messages: messages
 * to a patient at a set time, by email (sent by gestionale:send-scheduled-messages) or WhatsApp
 * (sent by hand from wa.me when due: no provider yet); only for the physiotherapists. Not in the menu: reached from the clock icon right of
 * "Gestionale fisioterapia" at the top of the sidebar (filament.gestionale.reminders-button).
 */
class Reminders extends Page
{
    protected static ?string $slug = 'reminders';

    protected static ?string $title = 'Reminders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.reminders';

    /** 'reminders' or 'scheduled'. */
    #[Url]
    public string $tab = 'reminders';

    public const WHATSAPP_API_TIP = 'Per i messaggi automatici su WhatsApp serve WhatsApp Business Platform (API), con messaggi a pagamento: circa 0,025 € l’uno.';

    /** The title with the "i": its tooltip says what automatic WhatsApp messages need. */
    public function getHeading(): Htmlable
    {
        return new HtmlString(view('filament.gestionale.reminders-heading', ['tip' => self::WHATSAPP_API_TIP])->render());
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['reminders', 'scheduled'], true)) {
            $this->tab = 'reminders';
        }
    }

    /** Only the reminders of the user: nobody else sees them. */
    private function reminders()
    {
        return Reminder::query()->where('user_id', auth()->id());
    }

    /**
     * The reminders between $start and $end for the calendar (resources/js/gestionale-reminders.js).
     *
     * @return list<array<string, mixed>>
     */
    public function getReminders(string $start, string $end, bool $showDone = true): array
    {
        $tz = config('gestionale.timezone');

        return $this->reminders()
            ->whereBetween('remind_at', [CarbonImmutable::parse($start)->utc(), CarbonImmutable::parse($end)->utc()])
            ->when(! $showDone, fn ($query) => $query->whereNull('done_at'))
            ->orderBy('remind_at')
            ->get()
            ->map(fn (Reminder $reminder) => [
                'id' => (string) $reminder->id,
                'title' => ($reminder->isDone() ? '✓ ' : '').$reminder->title,
                'start' => $reminder->remind_at->copy()->setTimezone($tz)->toIso8601String(),
                // Done: green; to do: light yellow, like a post-it.
                'backgroundColor' => $reminder->isDone() ? '#bbf7d0' : '#fff9b0',
                'borderColor' => $reminder->isDone() ? '#22c55e' : '#f5d000',
                'textColor' => '#111827',
                'classNames' => $reminder->isDone() ? ['gest-reminder-done'] : ['gest-reminder'],
            ])
            ->all();
    }

    /** Drag and drop in the calendar: the new time (the notification starts again from it). */
    public function moveReminder(int $id, string $start): bool
    {
        $reminder = $this->reminders()->find($id);
        if ($reminder === null) {
            return false;
        }

        $reminder->update(['remind_at' => CarbonImmutable::parse($start)->utc()]);

        return true;
    }

    /** A reminder takes 30 minutes in the calendar (defaultTimedEventDuration of gestionale-reminders.js). */
    public const SHOWN_MINUTES = 30;

    /** Last time of the day in the calendar (slotMaxTime of gestionale-reminders.js). */
    public const DAY_END = '23:00';

    /**
     * Copia / Incolla (cmd/ctrl+C and V, or the right click menu): a copy of the reminder at the
     * selected cell ($start: a time, or a day of the month view, keeping the time of the reminder),
     * to do again. It goes only if its 30 minutes are free (no other reminder of the user) and it
     * ends by the end of the day; else it says so.
     */
    public function pasteReminder(int $id, string $start): bool
    {
        $reminder = $this->reminders()->find($id);
        if ($reminder === null) {
            return false;
        }

        $tz = config('gestionale.timezone');

        try {
            $starts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
                ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $start.' '.$reminder->remind_at->copy()->setTimezone($tz)->format('H:i'), $tz)
                : CarbonImmutable::parse($start, $tz)->setTimezone($tz);
        } catch (\Throwable) {
            Notification::make()->warning()->title('Scegli la casella dove incollare il reminder')->send();

            return false;
        }

        $ends = $starts->addMinutes(self::SHOWN_MINUTES);

        if ($ends->gt($starts->setTimeFromTimeString(self::DAY_END))) {
            Notification::make()->warning()->title('Il reminder non ci sta')
                ->body('Occupa fino alle '.$ends->format('H:i').', oltre la fine della giornata ('.self::DAY_END.').')->send();

            return false;
        }

        $busy = $this->reminders()
            ->where('remind_at', '>', $starts->subMinutes(self::SHOWN_MINUTES)->utc())
            ->where('remind_at', '<', $ends->utc())
            ->orderBy('remind_at')
            ->first();

        if ($busy) {
            Notification::make()->warning()->title('Il reminder non ci sta')
                ->body('Servono le caselle dalle '.$starts->format('H:i').' alle '.$ends->format('H:i').', ma alle '.$busy->remind_at->copy()->setTimezone($tz)->format('H:i').' c’è già un altro reminder.')->send();

            return false;
        }

        $this->reminders()->create([
            ...$reminder->only(['title', 'description', 'channels', 'repeat']),
            'user_id' => auth()->id(),
            'remind_at' => $starts->utc(),
            'done_at' => null,
        ]);
        Notification::make()->success()->title('Reminder incollato')->body($starts->locale('it')->translatedFormat('D j M').', '.$starts->format('H:i'))->send();

        return true;
    }

    /** "Cancella" of the calendar (right click or cmd/ctrl+Backspace): only the user's reminders. */
    public function removeReminderAction(): Action
    {
        return Action::make('removeReminder')
            ->requiresConfirmation()
            ->modalHeading('Eliminare il reminder?')
            ->modalSubmitActionLabel('Elimina')
            ->color('danger')
            ->record(fn (array $arguments) => $this->reminders()->find($arguments['id'] ?? null))
            ->authorize(fn (?Reminder $record) => $record !== null)
            ->action(function (Reminder $record): void {
                $record->delete();

                Notification::make()->success()->title('Reminder eliminato')->send();
                $this->dispatch('gestionale-reminders-refresh');
            });
    }

    public function createReminderAction(): Action
    {
        return $this->configureReminderModal(Action::make('createReminder'))
            ->label('Nuovo reminder')
            ->modalHeading('Nuovo reminder')
            ->fillForm(function (array $arguments): array {
                $tz = config('gestionale.timezone');
                $start = isset($arguments['start'])
                    ? CarbonImmutable::parse($arguments['start'])->setTimezone($tz)
                    : CarbonImmutable::now($tz)->addMinutes(15 - CarbonImmutable::now($tz)->minute % 15)->second(0);

                return [
                    'remind_at' => $start->utc()->format('Y-m-d H:i:s'),
                    'channels' => ['email'],
                    'repeat' => ReminderRepeat::Never->value,
                    'done' => false,
                ];
            })
            ->action(function (array $data): void {
                $this->reminders()->create($this->reminderAttributes($data) + ['user_id' => auth()->id()]);

                Notification::make()->success()->title('Reminder creato')->send();
                $this->dispatch('gestionale-reminders-refresh');
            });
    }

    public function editReminderAction(): Action
    {
        return $this->configureReminderModal(Action::make('editReminder'))
            ->modalHeading('Modifica reminder')
            ->record(fn (array $arguments) => $this->reminders()->find($arguments['id'] ?? null))
            // Only the owner's reminders are found: anyone else's is not opened.
            ->authorize(fn (?Reminder $record) => $record !== null)
            ->fillForm(fn (Reminder $record): array => [
                'title' => $record->title,
                'description' => $record->description,
                'remind_at' => $record->remind_at->format('Y-m-d H:i:s'),
                'channels' => $record->channels,
                'repeat' => $record->repeat->value,
                'done' => $record->isDone(),
            ])
            ->action(function (array $data, Reminder $record): void {
                $record->update($this->reminderAttributes($data, $record));

                Notification::make()->success()->title('Reminder salvato')->send();
                $this->dispatch('gestionale-reminders-refresh');
            })
            ->extraModalFooterActions(fn (Action $action): array => [
                Action::make('deleteReminder')
                    ->label('Elimina')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Eliminare il reminder?')
                    ->cancelParentActions()
                    ->action(function () use ($action): void {
                        $action->getRecord()?->delete();

                        Notification::make()->success()->title('Reminder eliminato')->send();
                        $this->dispatch('gestionale-reminders-refresh');
                    }),
            ]);
    }

    private function configureReminderModal(Action $action): Action
    {
        return $action
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Salva')
            ->modalCancelActionLabel('Annulla')
            ->schema([
                TextInput::make('title')
                    ->label('Titolo')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Descrizione')
                    ->rows(3)
                    ->maxLength(5000),
                Grid::make(2)->schema([
                    DateTimePicker::make('remind_at')
                        ->label('Data e ora')
                        ->native(false)
                        ->displayFormat('d-m-Y H:i')
                        ->seconds(false)
                        ->minutesStep(5)
                        ->required(),
                    Select::make('repeat')
                        ->label('Notifica ogni')
                        ->helperText('Se non viene segnato come fatto.')
                        ->options(ReminderRepeat::class)
                        ->native()
                        ->selectablePlaceholder(false)
                        ->required(),
                ]),
                CheckboxList::make('channels')
                    ->label('Tipo di notifica')
                    ->options(Reminder::CHANNELS)
                    ->in(array_keys(Reminder::CHANNELS))
                    ->columns(2)
                    ->required()
                    ->helperText('WhatsApp non è ancora attivo: per ora la notifica arriva solo per email.'),
                Checkbox::make('done')
                    ->label('Fatto'),
            ]);
    }

    /** The attributes to save from the form; "Fatto" keeps the time it was first checked. */
    private function reminderAttributes(array $data, ?Reminder $reminder = null): array
    {
        return [
            'title' => $data['title'],
            'description' => filled($data['description'] ?? null) ? $data['description'] : null,
            'remind_at' => CarbonImmutable::parse($data['remind_at'])->utc(),
            'channels' => array_values(array_intersect(array_keys(Reminder::CHANNELS), $data['channels'] ?? [])),
            'repeat' => $data['repeat'],
            'done_at' => ($data['done'] ?? false) ? ($reminder?->done_at ?? now()) : null,
        ];
    }

    // ---- Scheduled messages ----------------------------------------------

    /** Only the physiotherapists write to the patients (not the accountants). */
    public function canScheduleMessages(): bool
    {
        return (bool) auth()->user()?->isPhysiotherapist();
    }

    /** Only the messages of the user. */
    private function messagesQuery()
    {
        return ScheduledMessage::query()->where('user_id', auth()->id());
    }

    /** The messages of the tab, the next ones first, then the past ones (latest first). @return Collection<int, ScheduledMessage> */
    public function scheduledMessages(): Collection
    {
        if (! $this->canScheduleMessages()) {
            return collect();
        }

        $messages = $this->messagesQuery()->with('patient')->get();

        return $messages->filter->isPending()->sortBy('send_at')
            ->concat($messages->reject->isPending()->sortByDesc('send_at'))
            ->values();
    }

    /** "Apri WhatsApp" of a due WhatsApp message: marked as sent (the text is sent from WhatsApp). */
    public function markWhatsappSent(int $id): void
    {
        $message = $this->canScheduleMessages() ? $this->messagesQuery()->find($id) : null;
        if ($message?->channel === 'whatsapp' && $message->isPending()) {
            $message->update(['sent_at' => now()]);
        }
    }

    public function createMessageAction(): Action
    {
        return $this->configureMessageModal(Action::make('createMessage'))
            ->label('Nuovo messaggio')
            ->icon(Heroicon::Plus)
            ->modalHeading('Nuovo messaggio')
            ->authorize(fn () => $this->canScheduleMessages())
            ->fillForm(fn (): array => [
                'channel' => 'email',
                'send_at' => CarbonImmutable::now(config('gestionale.timezone'))->addHour()->startOfHour()->utc()->format('Y-m-d H:i:s'),
            ])
            ->action(function (array $data): void {
                $this->messagesQuery()->create($this->messageAttributes($data) + ['user_id' => auth()->id()]);

                Notification::make()->success()->title('Messaggio programmato')->send();
            });
    }

    public function editMessageAction(): Action
    {
        return $this->configureMessageModal(Action::make('editMessage'))
            ->modalHeading('Modifica messaggio')
            ->record(fn (array $arguments) => $this->canScheduleMessages() ? $this->messagesQuery()->find($arguments['id'] ?? null) : null)
            // Only the user's messages not sent yet.
            ->authorize(fn (?ScheduledMessage $record) => $record?->isPending() ?? false)
            ->fillForm(fn (ScheduledMessage $record): array => [
                'patient_id' => $record->patient_id,
                'channel' => $record->channel,
                'subject' => $record->subject,
                'send_at' => $record->send_at->format('Y-m-d H:i:s'),
                'body' => $record->body,
            ])
            ->action(function (array $data, ScheduledMessage $record): void {
                $record->update($this->messageAttributes($data));

                Notification::make()->success()->title('Messaggio salvato')->send();
            });
    }

    public function deleteMessageAction(): Action
    {
        return Action::make('deleteMessage')
            ->requiresConfirmation()
            ->modalHeading('Eliminare il messaggio?')
            ->modalSubmitActionLabel('Elimina')
            ->color('danger')
            ->record(fn (array $arguments) => $this->canScheduleMessages() ? $this->messagesQuery()->find($arguments['id'] ?? null) : null)
            ->authorize(fn (?ScheduledMessage $record) => $record?->isPending() ?? false)
            ->action(function (ScheduledMessage $record): void {
                $record->delete();

                Notification::make()->success()->title('Messaggio eliminato')->send();
            });
    }

    private function configureMessageModal(Action $action): Action
    {
        return $action
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Salva')
            ->modalCancelActionLabel('Annulla')
            ->schema([
                Select::make('patient_id')
                    ->label('Paziente')
                    ->placeholder('Cerca paziente...')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Patient::query()
                        ->where(fn ($q) => $q->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
                        ->orderBy('last_name')->limit(50)->get()
                        ->mapWithKeys(fn (Patient $patient) => [$patient->id => $patient->full_name]))
                    ->getOptionLabelUsing(fn ($value) => Patient::find($value)?->full_name)
                    ->required()
                    ->live(),
                Grid::make(2)->schema([
                    DateTimePicker::make('send_at')
                        ->label('Data e ora di invio')
                        ->native(false)
                        ->displayFormat('d-m-Y H:i')
                        ->seconds(false)
                        ->minutesStep(5)
                        ->required(),
                    ToggleButtons::make('channel')
                        ->label('Invia con')
                        ->options(ScheduledMessage::CHANNELS)
                        ->icons(['email' => Heroicon::OutlinedEnvelope, 'whatsapp' => Heroicon::OutlinedChatBubbleLeftRight])
                        ->inline()
                        ->required()
                        ->live()
                        // The patient must have the contact of the channel.
                        ->rule(fn (callable $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                            $patient = Patient::find($get('patient_id'));
                            if ($patient === null) {
                                return;
                            }
                            if ($value === 'email' && blank($patient->email)) {
                                $fail('Il paziente non ha un indirizzo email.');
                            }
                            if ($value === 'whatsapp' && $patient->whatsappNumber() === null) {
                                $fail('Il paziente non ha un numero di cellulare valido.');
                            }
                        })
                        ->helperText(fn (callable $get) => $get('channel') === 'whatsapp'
                            ? 'WhatsApp non è ancora collegato: all’ora indicata il messaggio comparirà qui come "Da inviare su WhatsApp", con il pulsante per aprirlo con il testo già pronto.'
                            : 'L’email parte in automatico all’ora indicata.'),
                ]),
                // Only for an email.
                TextInput::make('subject')
                    ->label('Oggetto')
                    ->placeholder(fn () => 'Messaggio da '.self::studioName())
                    ->helperText('Se lo lasci vuoto: "Messaggio da '.self::studioName().'".')
                    ->maxLength(150)
                    ->visible(fn (callable $get) => $get('channel') === 'email'),
                Textarea::make('body')
                    ->label('Testo')
                    ->rows(6)
                    ->required()
                    ->maxLength(2000),
            ]);
    }

    private static function studioName(): string
    {
        return (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
    }

    private function messageAttributes(array $data): array
    {
        return [
            'patient_id' => (int) $data['patient_id'],
            'channel' => $data['channel'],
            'subject' => $data['channel'] === 'email' && filled($data['subject'] ?? null) ? trim($data['subject']) : null,
            'send_at' => CarbonImmutable::parse($data['send_at'])->utc(),
            'body' => $data['body'],
        ];
    }
}
