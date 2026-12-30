<?php

namespace App\Filament\Pages;

use App\Filament\Resources\RsaFacilities\RsaFacilityResource;
use App\Filament\Support\FormHelpers;
use App\Models\RsaDay;
use App\Models\RsaFacility;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * "Giornate RSA" (button below the Calendario): the hours worked at the RSA, by month, with the
 * amount and whether they are billed. Billed days are linked to their invoice and cannot be changed.
 */
class GiornateRsa extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'calendario/giornate-rsa';

    protected static ?string $title = 'Giornate RSA';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.giornate-rsa';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', RsaDay::class) ?? false;
    }

    public function getSubheading(): string
    {
        return 'Le ore che lavori nelle RSA, da fatturare una volta al mese. Non inserire nomi o dati dei pazienti.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calendar')
                ->label('Calendario')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->url(Calendario::getUrl()),
            $this->dayAction(CreateAction::make('addDay'))
                ->label('Aggiungi giornata')
                ->model(RsaDay::class)
                ->modalHeading('Nuova giornata RSA')
                ->createAnother(false)
                ->visible(fn () => RsaFacility::active()->exists()),
            Action::make('addRsa')
                ->label('Aggiungi una RSA')
                ->url(RsaFacilityResource::getUrl('create'))
                ->visible(fn () => ! RsaFacility::active()->exists()),
        ];
    }

    /** The months with days, and the current one: "2026-12" => "Dicembre 2026". */
    public static function months(): array
    {
        $months = RsaDay::query()->distinct()->pluck('date')->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->push(now()->format('Y-m'))->unique()->sortDesc()->values();

        return $months->mapWithKeys(fn (string $m) => [$m => ucfirst(Carbon::createFromFormat('Y-m-d', "{$m}-01")->locale('it')->translatedFormat('F Y'))])->all();
    }

    /** "Riepilogo": by RSA and month, with "Fattura il mese" where something is left to bill. */
    public function getSummary(): \Illuminate\Support\Collection
    {
        return \App\Services\Gestionale\RsaBilling::summary()->take(24);
    }

    public static function billMonthUrl(RsaFacility $rsa, int $year, int $month): string
    {
        return \App\Filament\Resources\Invoices\InvoiceResource::getUrl('create', ['rsa' => $rsa->id, 'mese' => sprintf('%04d-%02d', $year, $month)]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(RsaDay::query()->with(['facility', 'invoice']))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Data')
                    ->sortable()
                    ->formatStateUsing(fn (Carbon $state) => ucfirst($state->locale('it')->translatedFormat('D d-m-Y'))),
                TextColumn::make('facility.name')
                    ->label('RSA')
                    ->html()
                    ->formatStateUsing(fn (RsaDay $record) => '<span class="gest-rsa-dot" style="background:'.e($record->facility->color).'"></span>'.e($record->facility->name)),
                TextColumn::make('time')
                    ->label('Durata')
                    ->state(fn (RsaDay $record) => $record->timeLabel()),
                TextColumn::make('hours')
                    ->label('Ore')
                    ->formatStateUsing(fn ($state) => RsaDay::hoursText($state))
                    ->summarize(Sum::make()->label('Totale ore')->formatStateUsing(fn ($state) => RsaDay::hoursText($state))),
                TextColumn::make('amount')
                    ->label('Importo')
                    ->state(fn (RsaDay $record) => $record->amount())
                    ->formatStateUsing(fn ($state) => self::money($state))
                    ->summarize(Summarizer::make()->label('Totale')->using(fn ($query) => (float) $query
                        ->join('rsa_facilities', 'rsa_facilities.id', '=', 'rsa_days.rsa_facility_id')
                        ->sum(\Illuminate\Support\Facades\DB::raw('ROUND(rsa_days.hours * rsa_facilities.hourly_rate, 2)')))
                        ->formatStateUsing(fn ($state) => self::money($state))),
                TextColumn::make('invoice_id')
                    ->label('Fatturata')
                    ->state(fn (RsaDay $record) => $record->isInvoiced() ? 'Sì · '.$record->invoice->display_number : 'No'.($record->bill_next_month ? ' · con '.$record->billingMonth()->locale('it')->translatedFormat('F Y') : ''))
                    ->badge()
                    ->color(fn (RsaDay $record) => $record->isInvoiced() ? 'success' : 'gray')
                    ->url(fn (RsaDay $record) => $record->isInvoiced() ? route('filament.gestionale.invoice.pdf', $record->invoice_id) : null, shouldOpenInNewTab: true),
                TextColumn::make('note')
                    ->label('Nota')
                    ->limit(40)
                    ->placeholder('—'),
            ])
            ->filters([
                Filter::make('month')
                    ->schema([
                        Select::make('value')
                            ->label('Mese')
                            ->options(fn () => self::months())
                            ->placeholder('Tutti i mesi')
                            ->default(now()->format('Y-m')),
                    ])
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->inMonth(...array_map('intval', explode('-', $data['value'])))
                        : $query)
                    ->indicateUsing(fn (array $data) => filled($data['value'] ?? null) ? 'Mese: '.(self::months()[$data['value']] ?? $data['value']) : null),
                SelectFilter::make('rsa_facility_id')
                    ->label('RSA')
                    ->options(fn () => RsaFacility::orderBy('name')->pluck('name', 'id')),
                TernaryFilter::make('invoiced')
                    ->label('Fatturata')
                    ->trueLabel('Sì')
                    ->falseLabel('No')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('invoice_id'),
                        false: fn (Builder $query) => $query->whereNull('invoice_id'),
                    ),
            ])
            ->deferFilters(false)
            ->recordActions([
                ActionGroup::make([
                    $this->dayAction(EditAction::make())
                        ->modalHeading('Modifica giornata RSA'),
                    DeleteAction::make()
                        ->modalHeading('Eliminare la giornata?'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray')
                    ->visible(fn (RsaDay $record) => ! $record->isInvoiced()),
            ])
            ->emptyStateHeading('Nessuna giornata')
            ->emptyStateDescription(fn () => RsaFacility::active()->exists()
                ? 'Clicca "Aggiungi giornata" per segnare le ore lavorate in una RSA.'
                : 'Prima aggiungi una RSA in Clienti › Anagrafica RSA.')
            ->paginated([25, 50, 100]);
    }

    /** The form of a day, and its hours on save (from the times, or from the RSA for a full or half day). */
    private function dayAction(CreateAction|EditAction $action): CreateAction|EditAction
    {
        return $action
            ->modalWidth(Width::TwoExtraLarge)
            ->schema([
                Grid::make(2)->schema([
                    Select::make('rsa_facility_id')
                        ->label('RSA')
                        ->options(fn (?RsaDay $record) => RsaFacility::query()
                            ->where(fn ($q) => $q->where('is_active', true)->when($record, fn ($q) => $q->orWhere('id', $record->rsa_facility_id)))
                            ->orderBy('name')->pluck('name', 'id'))
                        ->default(fn () => RsaFacility::active()->count() === 1 ? RsaFacility::active()->value('id') : null)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            if (! array_key_exists((string) $get('duration'), self::durationsOf($get('rsa_facility_id')))) {
                                $set('duration', 'hours');
                            }
                            $set('break_minutes', (int) (RsaFacility::find($get('rsa_facility_id'))?->default_break_minutes ?? RsaFacility::DEFAULT_BREAK));
                        }),
                    DatePicker::make('date')
                        ->label('Data')
                        ->native(false)
                        ->displayFormat('d-m-Y')
                        ->default(today())
                        ->required(),
                    Select::make('duration')
                        ->label('Durata')
                        ->options(fn (Get $get) => self::durationsOf($get('rsa_facility_id')))
                        ->default('hours')
                        ->selectablePlaceholder(false)
                        ->live()
                        ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: '"Giornata intera" e "Mezza giornata" compaiono quando ne scrivi le ore nella scheda della RSA.')
                        ->required(),
                    Text::make(fn (Get $get) => new HtmlString('<span class="gest-rsa-hours">'.e(self::hoursPreview($get)).'</span>'))
                        ->extraAttributes(['class' => 'gest-rsa-hours-wrap']),
                    // Every 15 minutes (00, 15, 30, 45); 9-18 proposed.
                    Select::make('starts_at')
                        ->label(fn (Get $get) => $get('duration') === 'hours' ? 'Dalle' : FormHelpers::optional('Dalle'))
                        ->options(RsaDay::timeOptions())
                        ->default('09:00')
                        ->placeholder('—')
                        ->formatStateUsing(fn (?string $state) => $state ? substr($state, 0, 5) : null)
                        ->in(array_keys(RsaDay::timeOptions()))
                        ->live()
                        ->required(fn (Get $get) => $get('duration') === 'hours'),
                    Select::make('ends_at')
                        ->label(fn (Get $get) => $get('duration') === 'hours' ? 'Alle' : FormHelpers::optional('Alle'))
                        ->options(RsaDay::timeOptions())
                        ->default('18:00')
                        ->placeholder('—')
                        ->formatStateUsing(fn (?string $state) => $state ? substr($state, 0, 5) : null)
                        ->in(array_keys(RsaDay::timeOptions()))
                        ->live()
                        ->required(fn (Get $get) => $get('duration') === 'hours' || filled($get('starts_at')))
                        ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get) {
                            if (filled($get('starts_at')) && filled($value) && $value <= $get('starts_at')) {
                                $fail("L'ora di fine deve essere dopo l'ora di inizio.");
                            }
                        }),
                    Select::make('break_minutes')
                        ->label('Pausa')
                        ->options(RsaDay::breakOptions())
                        ->selectablePlaceholder(false)
                        ->default(fn () => (int) (RsaFacility::active()->count() === 1 ? RsaFacility::active()->value('default_break_minutes') : RsaFacility::DEFAULT_BREAK))
                        ->in(array_keys(RsaDay::breakOptions()))
                        ->live()
                        ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'La pausa pranzo, non pagata: si toglie dalle ore. Es. dalle 9 alle 18 con 60 minuti di pausa = 8 ore. La pausa predefinita si imposta nella scheda della RSA.')
                        ->visible(fn (Get $get) => $get('duration') === 'hours'),
                    Checkbox::make('bill_next_month')
                        ->label('Fattura il mese seguente')
                        ->helperText('La giornata entra nella fattura del mese dopo, non in quella del suo mese.')
                        ->columnSpanFull(),
                    Textarea::make('note')
                        ->label(FormHelpers::optional('Nota'))
                        ->placeholder('Es. riunione di équipe')
                        ->helperText('Non inserire nomi o dati dei pazienti.')
                        ->rows(2)
                        ->maxLength(500)
                        ->columnSpanFull(),
                ]),
            ])
            ->mutateDataUsing(fn (array $data) => self::withHours($data));
    }

    private static function durationsOf(mixed $facilityId): array
    {
        return RsaFacility::find($facilityId)?->durations() ?? ['hours' => RsaDay::DURATIONS['hours']];
    }

    private static function hoursFor(array $data): float
    {
        return match ($data['duration'] ?? 'hours') {
            'full_day' => (float) RsaFacility::find($data['rsa_facility_id'] ?? null)?->full_day_hours,
            'half_day' => (float) RsaFacility::find($data['rsa_facility_id'] ?? null)?->half_day_hours,
            default => RsaDay::hoursBetween($data['starts_at'] ?? null, $data['ends_at'] ?? null, (int) ($data['break_minutes'] ?? 0)),
        };
    }

    private static function hoursPreview(Get $get): string
    {
        $hours = self::hoursFor(['duration' => $get('duration'), 'rsa_facility_id' => $get('rsa_facility_id'), 'starts_at' => $get('starts_at'), 'ends_at' => $get('ends_at'), 'break_minutes' => $get('break_minutes')]);

        return $hours > 0 ? 'Ore: '.RsaDay::hoursText($hours) : '';
    }

    private static function withHours(array $data): array
    {
        if (! array_key_exists($data['duration'] ?? 'hours', self::durationsOf($data['rsa_facility_id'] ?? null))) {
            $data['duration'] = 'hours';
        }

        // The break counts only for "Ore" (a full or half day has its own hours).
        $data['break_minutes'] = $data['duration'] === 'hours' ? (int) ($data['break_minutes'] ?? 0) : 0;
        $data['hours'] = self::hoursFor($data);

        if ($data['hours'] <= 0) {
            throw ValidationException::withMessages($data['break_minutes'] > 0
                ? ['mountedActions.0.data.break_minutes' => 'La pausa è più lunga delle ore lavorate.']
                : ['mountedActions.0.data.ends_at' => "L'ora di fine deve essere dopo l'ora di inizio."]);
        }

        return $data;
    }

    public static function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, ',', '.').' €';
    }
}
