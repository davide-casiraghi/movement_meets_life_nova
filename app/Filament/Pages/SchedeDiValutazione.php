<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Models\EvaluationTemplate;
use App\Models\Scales\ScaleResult;
use App\Scales\Scale;
use App\Scales\Scales;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Schede di valutazione: "Le mie schede" (evaluation_templates, written in the editor)
 * and the "Scale di valutazione" (written in code, app/Scales: only previewed here).
 * "Nuova scheda" always adds to "Le mie schede".
 */
class SchedeDiValutazione extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'schede-di-valutazione';

    protected static ?string $title = 'Schede di valutazione';

    protected static ?string $navigationLabel = 'Schede di valutazione';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.schede-di-valutazione';

    #[Url]
    public string $tab = 'mine';

    /** "Test ortopedici": the Google Sheets of the orthopedic tests, opened in another window. */
    public const ORTHOPEDIC_TESTS_URL = 'https://docs.google.com/spreadsheets/d/1Lez8u-1l3xRW4K3eaIuWsFQc-qYfduB32CDrm--3s98/edit?usp=drivesdk';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', EvaluationTemplate::class) ?? false;
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['mine', 'library', 'orthopedic'], true)) {
            $this->tab = 'mine';
        }
    }

    public function getSubheading(): string
    {
        return 'Le tue schede e le scale di valutazione';
    }

    public function updatedTab(): void
    {
        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->resetTable();
        // Each tab has its own rows per page (the library shows all the scales on one page).
        $this->tableRecordsPerPage = $this->getDefaultTableRecordsPerPageSelectOption();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newSheet')
                ->label('Nuova scheda')
                ->icon(Heroicon::Plus)
                ->url(EvaluationTemplateResource::getUrl('create')),
        ];
    }

    public function mySheetsCount(): int
    {
        return EvaluationTemplate::count();
    }

    public function librarySheetsCount(): int
    {
        return count(Scales::all());
    }

    /** @return Collection<string, array{key: string, name: string, updated_on: Carbon, patient_fillable: bool}> */
    public static function library(): Collection
    {
        $fillable = Scales::patientFillable();

        return collect(Scales::all())->map(fn (string $scale, string $key) => [
            'key' => $key,
            'name' => $scale::name(),
            'category' => $scale::category(),
            'subcategory' => $scale::subcategory(),
            'assesses' => $scale::assesses(),
            'population' => $scale::population(),
            'updated_on' => Carbon::parse($scale::updatedOn()),
            'patient_fillable' => in_array($key, $fillable, true),
            'performance_test' => $scale::therapistOnly(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $this->tab === 'library' ? $this->libraryTable($table) : $this->mySheetsTable($table);
    }

    private function mySheetsTable(Table $table): Table
    {
        return $table
            ->query(EvaluationTemplate::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state, EvaluationTemplate $record) => new HtmlString(
                        e($state).($record->is_default ? ' <span class="gest-default-badge">Default</span>' : '')
                    )),
                TextColumn::make('updated_at')
                    ->label('Ultima modifica')
                    ->formatStateUsing(fn (Carbon $state) => self::date($state))
                    // Sheets changed on the same day keep their order.
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('updated_at', $direction)->orderBy('id', $direction === 'desc' ? 'asc' : 'desc')),
            ])
            ->recordUrl(fn (EvaluationTemplate $record) => EvaluationTemplateResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    Action::make('edit')
                        ->label('Modifica')
                        ->icon(Heroicon::Pencil)
                        ->url(fn (EvaluationTemplate $record) => EvaluationTemplateResource::getUrl('edit', ['record' => $record])),
                    Action::make('duplicate')
                        ->label('Duplica')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->action(fn (EvaluationTemplate $record) => $this->duplicate($record->name, (string) $record->content)),
                    DeleteAction::make()
                        ->label('Elimina')
                        ->icon(Heroicon::Trash)
                        ->color('gray')
                        ->modalHeading('Eliminare la scheda?')
                        ->successNotificationTitle('Scheda eliminata'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyState(view('filament.gestionale.evaluation-sheets-empty'));
    }

    private function libraryTable(Table $table): Table
    {
        return $table
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage, array $filters): LengthAwarePaginator {
                $category = $filters['category']['value'] ?? null;
                // "Categoria › Sottocategoria": "Generale" is in more categories.
                $subcategory = $filters['category']['subcategory'] ?? null;
                $scales = self::library()
                    ->when(filled($search), fn (Collection $scales) => $scales->filter(fn (array $scale) => str_contains(mb_strtolower($scale['name']), mb_strtolower($search))))
                    ->when(filled($category), fn (Collection $scales) => $scales->where('category', $category))
                    ->when(filled($subcategory), fn (Collection $scales) => $scales->filter(fn (array $scale) => $scale['category'].' › '.$scale['subcategory'] === $subcategory));

                // By name, unless sorted by category.
                $scales = in_array($sortColumn, ['category', 'subcategory'], true)
                    ? $scales->sortBy([['category', $sortDirection === 'desc' ? 'desc' : 'asc'], ['subcategory', $sortDirection === 'desc' ? 'desc' : 'asc'], ['name', 'asc']])
                    : $scales->sortBy('name', descending: $sortColumn === 'name' && $sortDirection === 'desc');

                return new LengthAwarePaginator($scales->forPage($page, $recordsPerPage), $scales->count(), $recordsPerPage, $page);
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('subcategory')
                    ->label('Sottocategoria')
                    ->wrapHeader()
                    ->wrap()
                    ->size(TextSize::Small)
                    ->sortable(),
                TextColumn::make('assesses')
                    ->label('Cosa valuta')
                    ->wrap()
                    ->size(TextSize::Small)
                    ->color('gray')
                    ->extraAttributes(['class' => 'gest-scale-col-text']),
                TextColumn::make('population')
                    ->label('Popolazione')
                    ->wrap()
                    ->size(TextSize::Small)
                    ->color('gray')
                    ->extraAttributes(['class' => 'gest-scale-col-text']),
                // The scales that "Invia questionario" of the patient page can send.
                ToggleColumn::make('patient_fillable')
                    ->label('Compilabile dal paziente')
                    ->wrapHeader()
                    ->tooltip(fn (array $record) => $record['performance_test'] ? 'Test eseguito dal terapista' : 'Il paziente può compilarla dal link di "Invia questionario"')
                    ->alignCenter()
                    ->disabled(fn (array $record) => $record['performance_test'] || ! auth()->user()->can('create', ScaleResult::class))
                    ->updateStateUsing(function (array $record, bool $state): bool {
                        abort_unless(auth()->user()->can('create', ScaleResult::class) && ! $record['performance_test'], 403);
                        Scales::setPatientFillable($record['key'], $state);

                        return $state;
                    }),
            ])
            ->filters([
                // Category and subcategory: the subcategories are those of the category chosen (all, grouped, without one).
                Filter::make('category')
                    ->schema([
                        Select::make('value')
                            ->label('Categoria')
                            ->placeholder('Tutte le categorie')
                            ->options(array_combine(Scale::CATEGORIES, Scale::CATEGORIES))
                            ->live()
                            ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => filled($state) && ! str_starts_with((string) $get('subcategory'), $state.' › ') ? $set('subcategory', null) : null),
                        Select::make('subcategory')
                            ->label('Sottocategoria')
                            ->placeholder('Tutte le sottocategorie')
                            ->options(fn (Get $get) => self::subcategoryOptions($get('value'))),
                    ])
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if (filled($data['value'] ?? null)) {
                            $indicators[] = Indicator::make('Categoria: '.$data['value'])->removeField('value');
                        }
                        if (filled($data['subcategory'] ?? null)) {
                            $indicators[] = Indicator::make('Sottocategoria: '.Str::after($data['subcategory'], ' › '))->removeField('subcategory');
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('preview')
                        ->label('Anteprima')
                        ->icon(Heroicon::OutlinedEye)
                        ->modalHeading(fn (array $record) => new HtmlString(
                            '<span class="gest-preview-eyebrow">Scala di valutazione</span>'.e($record['name'])
                        ))
                        ->modalDescription(fn (array $record) => 'Ultima modifica '.self::date($record['updated_on']))
                        ->modalContent(fn (array $record) => view('filament.gestionale.scales.preview', ['scale' => Scales::find($record['key'])]))
                        ->modalWidth(Width::FourExtraLarge)
                        ->extraModalWindowAttributes(['class' => 'gest-sheet-modal'])
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false),
                    Action::make('description')
                        ->label('Descrizione scala')
                        ->icon(Heroicon::OutlinedInformationCircle)
                        ->modalHeading(fn (array $record) => new HtmlString(
                            '<span class="gest-preview-eyebrow">Descrizione scala</span>'.e($record['name'])
                        ))
                        ->modalContent(fn (array $record) => view('filament.gestionale.scales.description', ['scale' => Scales::find($record['key'])]))
                        ->modalWidth(Width::TwoExtraLarge)
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->recordAction('preview')
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(50);
    }

    /** The options of "Sottocategoria" ("Categoria › Sottocategoria" => name): of $category, or all grouped by category. */
    public static function subcategoryOptions(?string $category): array
    {
        $options = fn (string $category) => collect(Scale::SUBCATEGORIES[$category] ?? [])->mapWithKeys(fn (string $subcategory) => [$category.' › '.$subcategory => $subcategory])->all();

        return filled($category)
            ? $options($category)
            : collect(Scale::SUBCATEGORIES)->map(fn (array $subcategories, string $category) => $options($category))->all();
    }

    /** "Duplica": a copy in "Le mie schede" (named "… (copia)" when copying one of them). */
    private function duplicate(string $name, string $content, bool $copy = true): void
    {
        abort_unless(auth()->user()->can('create', EvaluationTemplate::class), 403);

        $sheet = EvaluationTemplate::create([
            'name' => Str::limit($copy ? "{$name} (copia)" : $name, 150, ''),
            'content' => $content,
        ]);

        Notification::make()->title("«{$sheet->name}» aggiunta alle tue schede")->success()->send();

        if ($this->tab !== 'mine') {
            $this->tab = 'mine';
            $this->updatedTab();
        }
    }

    private static function date(Carbon $date): string
    {
        return $date->copy()->setTimezone(config('gestionale.timezone'))->locale('it')->translatedFormat('j M Y');
    }
}
