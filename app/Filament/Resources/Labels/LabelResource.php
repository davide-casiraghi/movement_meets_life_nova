<?php

namespace App\Filament\Resources\Labels;

use App\Filament\Resources\Labels\Pages\ManageLabels;
use App\Models\Label;
use BackedEnum;
use Closure;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Gestisci etichette": the labels of the practice, for the patients or the events of the
 * calendar. Reached from the labels of a patient (not in the menu). The name is encrypted
 * (Label), so the search is done in PHP.
 */
class LabelResource extends Resource
{
    protected static ?string $model = Label::class;

    protected static ?string $slug = 'etichette';

    protected static ?string $modelLabel = 'etichetta';

    protected static ?string $pluralModelLabel = 'etichette';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('name')
                    ->label('Nome etichetta')
                    ->placeholder('Inserisci il nome dell’etichetta')
                    ->required()
                    ->maxLength(60)
                    ->dehydrateStateUsing(fn (?string $state) => Label::clean($state))
                    ->rules([
                        fn (Get $get, ?Label $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                            if (Label::findByName((string) $value, (string) ($get('type') ?: Label::PATIENT), $record?->getKey())) {
                                $fail('Esiste già un’etichetta con questo nome.');
                            }
                        },
                    ])
                    ->columnSpan(2),
                Select::make('type')
                    ->label('Tipo')
                    ->options(Label::TYPES)
                    ->default(Label::PATIENT)
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->required()
                    // A label already given to patients stays a label of the patients.
                    ->disabled(fn (?Label $record) => $record?->patients()->exists() ?? false)
                    ->helperText(fn (?Label $record) => $record?->patients()->exists() ? 'È assegnata a dei pazienti.' : null),
                Toggle::make('is_active')
                    ->label('Attiva')
                    ->helperText('Un’etichetta disattivata resta sui pazienti che ce l’hanno, ma non si può più assegnare.')
                    ->default(true)
                    ->visibleOn('edit')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereKey(Label::idsMatching($search))),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->icon(fn (string $state) => $state === Label::CALENDAR ? Heroicon::CalendarDays : Heroicon::User)
                    ->formatStateUsing(fn (string $state) => Label::TYPES[$state] ?? $state),
                TextColumn::make('is_active')
                    ->label('Stato')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Attiva' : 'Disattivata')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('updated_at')
                    ->label('Aggiornata')
                    ->date('d M Y')
                    ->color('gray')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cerca etichetta...')
            ->emptyStateHeading('Nessuna etichetta')
            ->emptyStateDescription('Crea un’etichetta, oppure scrivila direttamente nelle etichette di un paziente.')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(Label::TYPES)
                    ->placeholder('Tutti'),
                SelectFilter::make('status')
                    ->label('Stato')
                    ->options(['active' => 'Attive', 'inactive' => 'Disattivate', 'all' => 'Tutte'])
                    ->default('active')
                    ->selectablePlaceholder(false)
                    // "Attive" is the normal view: a badge only when something else is chosen.
                    ->indicateUsing(fn (array $data) => match ($data['value'] ?? 'active') {
                        'inactive' => [Indicator::make('Stato: Disattivate')->removeField('value')],
                        'all' => [Indicator::make('Stato: Tutte')->removeField('value')],
                        default => [],
                    })
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? 'active') {
                        'inactive' => $query->where('is_active', false),
                        'all' => $query,
                        default => $query->active(),
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Modifica')
                        ->modalHeading('Modifica etichetta')
                        ->modalWidth('xl')
                        ->modalSubmitActionLabel('Salva')
                        ->successNotificationTitle('Etichetta salvata'),
                    DeleteAction::make()
                        ->label('Elimina')
                        ->modalHeading(fn (Label $record) => 'Eliminare l’etichetta «'.$record->name.'»?')
                        ->modalDescription(function (Label $record): string {
                            $patients = $record->patients()->count();

                            return $patients
                                ? 'Verrà tolta da '.($patients === 1 ? '1 paziente' : $patients.' pazienti').'. Se vuoi solo non usarla più, disattivala da «Modifica».'
                                : 'L’etichetta verrà eliminata.';
                        })
                        ->modalSubmitActionLabel('Elimina')
                        ->successNotificationTitle('Etichetta eliminata'),
                ])->icon(Heroicon::EllipsisVertical),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLabels::route('/'),
        ];
    }
}
