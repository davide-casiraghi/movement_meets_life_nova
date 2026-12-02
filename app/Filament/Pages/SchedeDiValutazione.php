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
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Schede di valutazione: "Le mie schede" and the "Scale di valutazione" (the library), both
 * evaluation_templates (the library ones with `library`) written in the same editor.
 * "Nuova scheda" adds the sheet to the tab that is open.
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
        return 'Le tue schede e le scale di valutazione';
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
                ->url(fn () => EvaluationTemplateResource::getUrl('create', $this->tab === 'library' ? ['libreria' => 1] : [])),
        ];
    }

    public function mySheetsCount(): int
    {
        return EvaluationTemplate::query()->mine()->count();
    }

    public function librarySheetsCount(): int
    {
        return EvaluationTemplate::query()->library()->count();
    }

    public function table(Table $table): Table
    {
        return $this->tab === 'library' ? $this->libraryTable($table) : $this->mySheetsTable($table);
    }

    private function mySheetsTable(Table $table): Table
    {
        return $table
            ->query(EvaluationTemplate::query()->mine())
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
            ->query(EvaluationTemplate::query()->library())
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Ultima modifica')
                    ->formatStateUsing(fn (Carbon $state) => self::date($state))
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('updated_at', $direction)->orderBy('id', $direction === 'desc' ? 'asc' : 'desc')),
                // The sheets that "Invia questionario" of the patient page can send.
                ToggleColumn::make('patient_fillable')
                    ->label('Compilabile dal paziente')
                    ->tooltip('Il paziente può compilarla dal link di "Invia questionario"')
                    ->alignCenter()
                    ->disabled(fn (EvaluationTemplate $record) => ! auth()->user()->can('update', $record))
                    ->beforeStateUpdated(fn (EvaluationTemplate $record) => abort_unless(auth()->user()->can('update', $record), 403)),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('preview')
                        ->label('Anteprima')
                        ->icon(Heroicon::OutlinedEye)
                        ->modalHeading(fn (EvaluationTemplate $record) => new HtmlString(
                            '<span class="gest-preview-eyebrow">Scheda valutazione <span class="gest-preview-source">Scale di valutazione</span></span>'
                            .'<span class="gest-sheet-actions">'
                            .'<button type="button" class="gest-sheet-default" wire:click="useLibraryAsDefault('.$record->id.')">Usa come default</button>'
                            .'<button type="button" class="gest-sheet-duplicate" wire:click="duplicateLibrary('.$record->id.')">Duplica</button>'
                            .'</span>'
                            .e($record->name)
                        ))
                        ->modalDescription(fn (EvaluationTemplate $record) => 'Ultima modifica '.self::date($record->updated_at))
                        ->modalContent(fn (EvaluationTemplate $record) => view('filament.gestionale.evaluation-preview', ['html' => (string) $record->content]))
                        ->modalWidth(Width::FourExtraLarge)
                        ->extraModalWindowAttributes(['class' => 'gest-sheet-modal'])
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false),
                    Action::make('edit')
                        ->label('Modifica')
                        ->icon(Heroicon::Pencil)
                        ->visible(fn (EvaluationTemplate $record) => auth()->user()->can('update', $record))
                        ->url(fn (EvaluationTemplate $record) => EvaluationTemplateResource::getUrl('edit', ['record' => $record])),
                    Action::make('duplicate')
                        ->label('Duplica')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->action(fn (EvaluationTemplate $record) => $this->duplicateLibrary($record->id)),
                    // Only the sheets added here: the ones shipped with the app stay.
                    DeleteAction::make()
                        ->visible(fn (EvaluationTemplate $record) => auth()->user()->can('delete', $record))
                        ->label('Elimina')
                        ->icon(Heroicon::Trash)
                        ->color('gray')
                        ->modalHeading('Eliminare la scheda?')
                        ->successNotificationTitle('Scheda eliminata'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->recordAction('preview')
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }

    /** "Duplica" of a library sheet: a copy of it in "Le mie schede". */
    public function duplicateLibrary(int $id): void
    {
        $sheet = EvaluationTemplate::query()->library()->findOrFail($id);

        $this->duplicate($sheet->name, (string) $sheet->content, copy: false);
        $this->unmountAction();
    }

    /**
     * "Usa come default": the library sheet becomes the default one. It is copied
     * into "Le mie schede" (unless a copy with that name is already there).
     */
    public function useLibraryAsDefault(int $id): void
    {
        $sheet = EvaluationTemplate::query()->library()->findOrFail($id);
        abort_unless(auth()->user()->can('create', EvaluationTemplate::class), 403);

        $default = EvaluationTemplate::query()->mine()->where('name', $sheet->name)->first()
            ?? EvaluationTemplate::create(['name' => $sheet->name, 'content' => (string) $sheet->content]);

        EvaluationTemplate::whereKeyNot($default->getKey())->where('is_default', true)->update(['is_default' => false]);
        $default->update(['is_default' => true]);

        Notification::make()->title("«{$default->name}» è ora la scheda di default")->success()->send();
        $this->unmountAction();

        if ($this->tab !== 'mine') {
            $this->tab = 'mine';
            $this->updatedTab();
        }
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
