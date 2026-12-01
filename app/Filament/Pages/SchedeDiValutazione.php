<?php

namespace App\Filament\Pages;

use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Models\EvaluationTemplate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Schede di valutazione: "Le mie schede" (written in the editor) and the
 * "Libreria Standard" (config('gestionale.evaluation_library')). For now the
 * sheets hold placeholder text (lorem ipsum).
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

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', EvaluationTemplate::class) ?? false;
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['mine', 'library'], true)) {
            $this->tab = 'mine';
        }
    }

    public function getSubheading(): string
    {
        return 'Le tue schede e la libreria Standard';
    }

    public function updatedTab(): void
    {
        $this->tableSearch = '';
        $this->tableSort = null;
        $this->resetTable();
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

    /** @return Collection<string, array{key: string, name: string, updated_on: Carbon}> */
    public static function library(): Collection
    {
        return collect(config('gestionale.evaluation_library'))
            ->map(fn (array $sheet, string $key) => ['key' => $key, 'name' => $sheet['name'], 'updated_on' => Carbon::parse($sheet['updated_on'])]);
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
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator {
                $sheets = self::library()
                    ->when(filled($search), fn (Collection $sheets) => $sheets->filter(fn (array $sheet) => str_contains(mb_strtolower($sheet['name']), mb_strtolower($search))));

                $sheets = $sortColumn === 'name'
                    ? $sheets->sortBy('name', descending: $sortDirection === 'desc')
                    : $sheets->sortBy(fn (array $sheet) => $sheet['updated_on']->timestamp, descending: $sortDirection !== 'asc');

                return new LengthAwarePaginator($sheets->forPage($page, $recordsPerPage), $sheets->count(), $recordsPerPage, $page);
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('updated_on')
                    ->label('Ultima modifica')
                    ->formatStateUsing(fn (Carbon $state) => self::date($state))
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('preview')
                        ->label('Anteprima')
                        ->icon(Heroicon::OutlinedEye)
                        ->modalHeading(fn (array $record) => $record['name'])
                        ->modalDescription('Libreria Standard')
                        ->modalContent(fn () => view('filament.gestionale.evaluation-preview', ['html' => EvaluationTemplate::loremIpsum()]))
                        ->modalWidth(Width::ThreeExtraLarge)
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Chiudi')
                        ->extraModalFooterActions(fn (array $record) => [
                            Action::make('previewDuplicate')
                                ->label('Duplica nelle mie schede')
                                ->action(fn () => $this->duplicate($record['name'], EvaluationTemplate::loremIpsum(), copy: false))
                                ->cancelParentActions(),
                        ]),
                    Action::make('duplicate')
                        ->label('Duplica')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->action(fn (array $record) => $this->duplicate($record['name'], EvaluationTemplate::loremIpsum(), copy: false)),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->recordAction('preview')
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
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
