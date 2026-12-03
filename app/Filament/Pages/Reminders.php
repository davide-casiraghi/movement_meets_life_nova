<?php

namespace App\Filament\Pages;

use App\Enums\ReminderRepeat;
use App\Models\Reminder;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * "Reminders" and "Scheduled messages", in two tabs. Reminders: the personal reminders of the
 * user in a calendar (title, description, time, notification by email or WhatsApp, "Fatto",
 * "Notifica ogni" until done); sent by gestionale:send-reminders. Scheduled messages: still
 * under construction. Not in the menu: reached from the clock icon right of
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
                'backgroundColor' => $reminder->isDone() ? '#e5e7eb' : '#fde68a',
                'borderColor' => $reminder->isDone() ? '#9ca3af' : '#f59e0b',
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
}
