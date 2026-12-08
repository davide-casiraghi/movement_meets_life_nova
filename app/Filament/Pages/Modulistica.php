<?php

namespace App\Filament\Pages;

use App\Filament\Resources\FormTemplates\FormTemplateResource;
use App\Models\FormTemplate;
use BackedEnum;
use App\Models\Patient;
use App\Services\Gestionale\FormDocuments;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Radio;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Services\Gestionale\RemoteSigning;
use InvalidArgumentException;
use Throwable;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use App\Filament\Concerns\HasFormDocumentActions;
use Illuminate\Support\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Modulistica: "I miei moduli" (templates written in the editor) and the
 * "Libreria Standard" (ready-made forms from config('gestionale.form_library')).
 * "Anteprima" shows a form as a PDF; "Genera" fills it for a patient and
 * downloads it (see App\Services\Gestionale\FormDocuments).
 * The "⋮" menu of the page leads to the "Impostazioni consensi".
 * Still placeholders: Firma and Duplica.
 */
class Modulistica extends Page implements HasTable
{
    use HasFormDocumentActions;
    use InteractsWithTable;

    protected static ?string $slug = 'modulistica';

    protected static ?string $title = 'Modulistica';

    protected static ?string $navigationLabel = 'Modulistica';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.modulistica';

    #[Url]
    public string $tab = 'mine';

    /** "Genera modulistica" of the patient page: the patient is already chosen. */
    #[Url]
    public ?int $patient = null;

    protected function defaultFormsPatientId(): ?int
    {
        return $this->patient;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', FormTemplate::class) ?? false;
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['mine', 'library'], true)) {
            $this->tab = 'mine';
        }
    }

    public function getSubheading(): string
    {
        return 'I tuoi moduli e la libreria Standard';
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
            Action::make('newTemplate')
                ->label('Nuovo modulo')
                ->icon(Heroicon::Plus)
                ->url(FormTemplateResource::getUrl('create')),
            ActionGroup::make([
                Action::make('consentSettings')
                    ->label('Impostazioni consensi')
                    ->url(ImpostazioniConsensi::getUrl()),
            ])
                ->icon(Heroicon::EllipsisVertical)
                ->color('gray')
                ->button()
                ->outlined()
                ->label('')
                ->tooltip('Altre azioni'),
        ];
    }

    public function myTemplatesCount(): int
    {
        return FormTemplate::count();
    }

    /** @return Collection<string, array{key: string, name: string, updated_on: Carbon}> */
    public static function library(): Collection
    {
        return collect(config('gestionale.form_library'))
            ->map(fn (array $form, string $key) => ['key' => $key, 'name' => $form['name'], 'updated_on' => Carbon::parse($form['updated_on'])]);
    }

    public function table(Table $table): Table
    {
        return $this->tab === 'library' ? $this->libraryTable($table) : $this->myTemplatesTable($table);
    }

    private function myTemplatesTable(Table $table): Table
    {
        return $table
            ->query(FormTemplate::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Ultima modifica')
                    ->formatStateUsing(fn (Carbon $state) => $state->setTimezone(config('gestionale.timezone'))->locale('it')->translatedFormat('j M Y'))
                    ->sortable(),
            ])
            ->recordUrl(fn (FormTemplate $record) => FormTemplateResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                $this->signRowAction(fn (FormTemplate $record) => "tpl:{$record->id}"),
                $this->generateRowAction(fn (FormTemplate $record) => "tpl:{$record->id}"),
                ActionGroup::make([
                    $this->previewAction(fn (FormTemplate $record) => "tpl:{$record->id}", 'I miei moduli'),
                    Action::make('edit')
                        ->label('Modifica')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(fn (FormTemplate $record) => FormTemplateResource::getUrl('edit', ['record' => $record])),
                    // "Duplica": a copy of the form, "<name> (copia)", among "I miei moduli".
                    Action::make('duplicate')
                        ->label('Duplica')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->authorize(fn () => auth()->user()->can('create', FormTemplate::class))
                        ->action(function (FormTemplate $record): void {
                            $copy = $record->replicate();
                            $copy->name = Str::limit($record->name, 240, '').' (copia)';
                            $copy->save();

                            Notification::make()->title("«{$copy->name}» creato")->success()->send();
                        }),
                    DeleteAction::make()->modalHeading('Eliminare il modulo?'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->toolbarActions([$this->signSelectedAction()])
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyState(view('filament.gestionale.form-templates-empty'));
    }

    private function libraryTable(Table $table): Table
    {
        return $table
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator {
                $forms = self::library()
                    ->when(filled($search), fn (Collection $forms) => $forms->filter(fn (array $form) => str_contains(mb_strtolower($form['name']), mb_strtolower($search))));

                $forms = $sortColumn === 'name'
                    ? $forms->sortBy('name', descending: $sortDirection === 'desc')
                    : $forms->sortBy(fn (array $form) => $form['updated_on']->timestamp, descending: $sortDirection !== 'asc');

                return new LengthAwarePaginator($forms->forPage($page, $recordsPerPage), $forms->count(), $recordsPerPage, $page);
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('updated_on')
                    ->label('Ultima modifica')
                    ->formatStateUsing(fn (Carbon $state) => $state->locale('it')->translatedFormat('j M Y'))
                    ->sortable(),
            ])
            ->recordActions([
                $this->signRowAction(fn (array $record) => "lib:{$record['key']}"),
                $this->generateRowAction(fn (array $record) => "lib:{$record['key']}"),
                ActionGroup::make([
                    $this->previewAction(fn (array $record) => "lib:{$record['key']}", 'Libreria Standard'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->recordAction('preview')
            ->toolbarActions([$this->signSelectedAction()])
            ->searchPlaceholder('Cerca per nome')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }

    /** "Firma" of a row: sends that form to a patient to be signed. */
    private function signRowAction(Closure $formKey): Action
    {
        return Action::make('sign')
            ->label('Firma')
            ->button()
            ->color('primary')
            ->size('sm')
            ->authorize(fn () => auth()->user()->can('create', SignedDocument::class))
            ->action(function (mixed $record) use ($formKey): void {
                $key = $formKey($record);

                if (! self::isReady($key)) {
                    self::notifyComingSoon(FormDocuments::find($key)['name'] ?? 'Firma');

                    return;
                }

                $this->replaceMountedAction('signForms', ['forms' => [$key]]);
            });
    }

    /** "Firma" of the selected forms: sends all of them together to a patient to be signed. */
    private function signSelectedAction(): BulkAction
    {
        return BulkAction::make('signSelected')
            ->label('Firma')
            ->icon(Heroicon::PencilSquare)
            ->color('primary')
            ->authorize(fn () => auth()->user()->can('create', SignedDocument::class))
            ->accessSelectedRecords()
            ->action(function (Collection $records): void {
                $keys = $records
                    ->map(fn (mixed $record) => $record instanceof FormTemplate ? "tpl:{$record->id}" : 'lib:'.(is_array($record) ? $record['key'] : $record))
                    ->filter(fn (string $key) => self::isReady($key))
                    ->values()
                    ->all();

                if ($keys === []) {
                    Notification::make()->title('Nessuno dei moduli selezionati ha un testo da firmare')->warning()->send();

                    return;
                }

                $this->replaceMountedAction('signForms', ['forms' => $keys]);
            });
    }

    /** "Genera" of a row: opens the "Genera modulistica" modal for that form. */
    private function generateRowAction(Closure $formKey): Action
    {
        return Action::make('generateForm')
            ->label('Genera')
            ->button()
            ->outlined()
            ->size('sm')
            ->action(function (mixed $record) use ($formKey): void {
                $key = $formKey($record);

                if (! self::isReady($key)) {
                    self::notifyComingSoon(FormDocuments::find($key)['name'] ?? 'Genera');

                    return;
                }

                $this->replaceMountedAction('generate', ['forms' => [$key]]);
            });
    }

    /** "Anteprima": the form as a PDF, with "Genera PDF" and "Firma" at the bottom. */
    private function previewAction(Closure $formKey, string $source): Action
    {
        return Action::make('preview')
            ->label('Anteprima')
            ->icon(Heroicon::OutlinedEye)
            ->modalHidden(fn (mixed $record) => ! self::isReady($formKey($record)))
            ->action(fn (mixed $record) => self::notifyComingSoon(FormDocuments::find($formKey($record))['name'] ?? 'Anteprima'))
            ->modalHeading(fn (mixed $record) => new HtmlString(
                '<span class="gest-preview-eyebrow">Modulo <span class="gest-preview-source">'.e($source).'</span></span>'
                .e(FormDocuments::find($formKey($record))['name'] ?? '')
            ))
            ->modalDescription(fn (mixed $record) => 'Ultima modifica '.self::date(FormDocuments::find($formKey($record))['updated_on'] ?? now()))
            ->modalContent(fn (mixed $record) => view('filament.gestionale.form-preview', [
                'url' => route('filament.gestionale.forms.preview', ['form' => $formKey($record), 'embed' => 1]),
            ]))
            ->modalWidth(Width::FiveExtraLarge)
            ->extraModalWindowAttributes(['class' => 'gest-preview-modal'])
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->extraModalFooterActions(fn (mixed $record) => [
                Action::make('previewGenerate')
                    ->label('Genera PDF')
                    ->outlined()
                    ->action(fn () => $this->replaceMountedAction('generate', ['forms' => [$formKey($record)]])),
                Action::make('previewSign')
                    ->label('Firma')
                    ->action(fn () => $this->replaceMountedAction('signForms', ['forms' => [$formKey($record)]])),
            ]);
    }

    private static function isReady(string $key): bool
    {
        return filled(FormDocuments::find($key)['html'] ?? null);
    }

    private static function date(Carbon $date): string
    {
        return $date->copy()->setTimezone(config('gestionale.timezone'))->locale('it')->translatedFormat('j M Y');
    }

    private static function notifyComingSoon(string $label): void
    {
        Notification::make()
            ->title("«{$label}»: in arrivo")
            ->body('Questa funzione non è ancora disponibile.')
            ->info()
            ->send();
    }
}
