<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Exercises\ExerciseResource;
use App\Models\Exercise;
use App\Support\Gestionale\ExerciseAreas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Esercizi: the exercise sheets of the practice (written in the editor, ExerciseEditor), with
 * a free search (name and text) and, in the funnel next to it, Categoria > Sottocategoria > Ambito.
 */
class Esercizi extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'esercizi';

    protected static ?string $title = 'Esercizi';

    protected static ?string $navigationLabel = 'Esercizi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 9;

    protected ?string $subheading = 'Progressioni per distretto e patologia';

    protected string $view = 'filament.pages.esercizi';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Exercise::class) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('new')
                ->label('Nuova patologia')
                ->icon(Heroicon::Plus)
                ->authorize(fn () => auth()->user()->can('create', Exercise::class))
                ->url(ExerciseResource::getUrl('create')),
            // Under "Nuova patologia" (theme: .gest-exercises-page): the text every new pathology starts from.
            Action::make('editDefaultTemplate')
                ->label('Edit default template')
                ->icon(Heroicon::PencilSquare)
                ->color('gray')
                ->authorize(fn () => auth()->user()->can('create', Exercise::class))
                ->url(ExerciseResource::getUrl('template')),
        ];
    }

    /** @return array<string> */
    public function getPageClasses(): array
    {
        return ['gest-exercises-page'];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Exercise::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Patologia')
                    ->weight('bold')
                    ->sortable()
                    // Free search: the name and the text of the sheet.
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('content', 'like', '%'.$search.'%'))),
                TextColumn::make('category')->label('Categoria')->sortable(),
                TextColumn::make('subcategory')->label('Sottocategoria')->sortable(),
                TextColumn::make('area')->label('Ambito')->placeholder('—')->sortable(),
                TextColumn::make('updated_at')->label('Aggiornato')->date('d/m/Y')->color('gray')->sortable(),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Cerca per patologia o testo dell’esercizio')
            ->recordUrl(fn (Exercise $record) => ExerciseResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Nessun esercizio')
            ->emptyStateDescription('Crea la prima scheda con «Nuova patologia».')
            ->filters([
                Filter::make('classification')
                    ->schema([
                        Select::make('category')
                            ->label('Categoria')
                            ->options(ExerciseAreas::categories())
                            ->placeholder('Tutte')
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                $set('subcategory', null);
                                $set('area', null);
                            }),
                        Select::make('subcategory')
                            ->label('Sottocategoria')
                            ->options(fn (Get $get) => ExerciseAreas::subcategories($get('category')))
                            ->placeholder('Tutte')
                            ->native(false)
                            ->disabled(fn (Get $get) => blank($get('category')))
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('area', null)),
                        Select::make('area')
                            ->label('Ambito')
                            ->options(fn (Get $get) => ExerciseAreas::areas($get('category'), $get('subcategory')))
                            ->placeholder('Tutti')
                            ->native(false)
                            ->disabled(fn (Get $get) => blank($get('subcategory'))),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['category'] ?? null, fn (Builder $q, $v) => $q->where('category', $v))
                        ->when($data['subcategory'] ?? null, fn (Builder $q, $v) => $q->where('subcategory', $v))
                        ->when($data['area'] ?? null, fn (Builder $q, $v) => $q->where('area', $v)))
                    ->indicateUsing(fn (array $data) => collect(['category' => 'Categoria', 'subcategory' => 'Sottocategoria', 'area' => 'Ambito'])
                        ->filter(fn ($label, $key) => filled($data[$key] ?? null))
                        ->map(fn ($label, $key) => Indicator::make($label.': '.$data[$key])->removeField($key))
                        ->values()->all()),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('edit')
                        ->label('Modifica')
                        ->icon(Heroicon::PencilSquare)
                        ->url(fn (Exercise $record) => ExerciseResource::getUrl('edit', ['record' => $record])),
                    DeleteAction::make()
                        ->label('Elimina')
                        ->modalHeading(fn (Exercise $record) => 'Eliminare l’esercizio «'.$record->name.'»?')
                        ->modalDescription('L’eliminazione è definitiva.')
                        ->successNotificationTitle('Esercizio eliminato'),
                ])->icon(Heroicon::EllipsisVertical),
            ]);
    }
}
