<?php

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Support\FormHelpers;
use App\Models\Appointment;
use App\Services\Gestionale\OnlineBooking;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Prenotazioni online: the appointments booked from the public page
 * "Prenota un trattamento" (appointments.source = online_booking).
 */
class PrenotazioniOnline extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'prenotazioni-online';

    protected static ?string $title = 'Prenotazione online';

    protected static ?string $navigationLabel = 'Prenotazioni online';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.prenotazioni-online';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Appointment::class) ?? false;
    }

    public function getSubheading(): string
    {
        return 'Gestisci le tue prenotazioni facilmente';
    }

    /** Top right, as "Nuovo servizio" in the Listino prezzi. */
    protected function getHeaderActions(): array
    {
        return [$this->manageBookingsAction()];
    }

    /** "Gestisci prenotazioni pazienti": still to be defined. */
    public function manageBookingsAction(): Action
    {
        return Action::make('manageBookings')
            ->label('Gestisci prenotazioni pazienti')
            ->icon(Heroicon::BookOpen)
            ->action(fn () => Notification::make()->info()->title('In arrivo')->body('Questa funzione sarà disponibile a breve.')->send());
    }

    public function table(Table $table): Table
    {
        $tz = config('gestionale.timezone');

        return $table
            ->query(Appointment::query()->where('source', OnlineBooking::SOURCE)->with('patient'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Appuntamento')
                    ->formatStateUsing(fn (CarbonInterface $state) => $state->copy()->setTimezone($tz)->locale('it')->translatedFormat('D j M Y, H:i'))
                    ->url(fn (Appointment $record) => Calendario::getUrl(['evento' => $record->id]))
                    ->tooltip('Apri nel calendario')
                    ->extraAttributes(['class' => 'gest-cell-link'])
                    ->sortable(),
                TextColumn::make('patient.last_name')
                    ->label('Paziente')
                    ->weight('bold')
                    ->formatStateUsing(fn (Appointment $record) => $record->patient?->full_name ?? '—')
                    ->url(fn (Appointment $record) => $record->patient ? PatientResource::getUrl('view', ['record' => $record->patient]) : null)
                    ->tooltip('Apri la scheda del paziente')
                    ->extraAttributes(['class' => 'gest-cell-link'])
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $q) => $q
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))),
                // The number, and next to a mobile the WhatsApp icon that opens a chat with the patient.
                TextColumn::make('phone')
                    ->label('Telefono')
                    ->state(fn (Appointment $record) => $record->patient?->mobile ?: $record->patient?->phone)
                    ->formatStateUsing(fn (string $state, Appointment $record) => FormHelpers::phoneWithWhatsApp($state, $record->patient?->whatsappNumber()))
                    ->html()
                    ->placeholder('—')
                    ->color('gray'),
                TextColumn::make('title')
                    ->label('Trattamento'),
                TextColumn::make('status')
                    ->label('Stato')
                    ->badge()
                    ->color(fn (AppointmentStatus $state) => match ($state) {
                        AppointmentStatus::Confirmed, AppointmentStatus::Completed => 'success',
                        AppointmentStatus::Cancelled, AppointmentStatus::NoShow => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Prenotata il')
                    ->formatStateUsing(fn (CarbonInterface $state) => $state->copy()->setTimezone($tz)->format('d/m/Y H:i'))
                    ->sortable()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('when')
                    ->label('Periodo')
                    ->options(['upcoming' => 'Prossime', 'past' => 'Passate'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'upcoming' => $query->where('starts_at', '>=', now()),
                        'past' => $query->where('starts_at', '<', now()),
                        default => $query,
                    }),
                SelectFilter::make('status')
                    ->label('Stato')
                    ->options(AppointmentStatus::class),
            ])
            ->defaultSort('starts_at', 'desc')
            ->searchPlaceholder('Cerca paziente, email, telefono...')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Nessuna prenotazione')
            ->emptyStateDescription('Le nuove prenotazioni online appariranno qui.');
    }
}
