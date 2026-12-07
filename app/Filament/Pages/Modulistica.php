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

                $this->replaceMountedAction('sendForSignature', ['forms' => [$key]]);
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

                $this->replaceMountedAction('sendForSignature', ['forms' => $keys]);
            });
    }

    /**
     * "Firma": the forms (one or the selected ones) go to the patient chosen, by email or WhatsApp,
     * with a personal link to read and sign them ("Firma a distanza", see RemoteSigning).
     */
    public function sendForSignatureAction(): Action
    {
        return Action::make('sendForSignature')
            ->modalHeading(new HtmlString('<span class="gest-modal-eyebrow">Modulistica</span>Invia da firmare'))
            ->modalDescription('Il paziente riceve un link personale, valido '.SignatureRequest::DAYS.' giorni: inserisce la sua data di nascita, legge i documenti, sceglie i consensi e firma dal telefono o dal computer. Poi riceve una copia per email.')
            ->modalWidth(Width::TwoExtraLarge)
            ->authorize(fn () => auth()->user()->can('create', SignedDocument::class))
            ->schema(fn (array $arguments) => [
                Select::make('patient_id')
                    ->label('Paziente')
                    ->placeholder('Cerca paziente...')
                    ->options(fn () => Patient::query()
                        ->orderBy('last_name')->orderBy('first_name')
                        ->get()
                        ->mapWithKeys(fn (Patient $patient) => [$patient->id => FormDocuments::patientLabel($patient)]))
                    ->searchable()
                    ->default(fn () => Patient::whereKey($this->patient)->value('id'))
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('signer', filled($state) ? 'patient' : null))
                    ->required(),
                Select::make('signer')
                    ->label('Chi firma')
                    ->options(fn (Get $get) => ($patient = Patient::find($get('patient_id'))) ? FormDocuments::signerOptions($patient) : [])
                    ->default(fn () => Patient::whereKey($this->patient)->exists() ? 'patient' : null)
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get) => filled($get('patient_id')))
                    ->live()
                    ->required(),
                Radio::make('channel')
                    ->label('Invia con')
                    ->options(SignatureRequest::CHANNELS)
                    ->descriptions(fn (Get $get) => ($patient = Patient::find($get('patient_id')))
                        ? collect(SignatureRequest::CHANNELS)
                            ->map(fn (string $label, string $channel) => RemoteSigning::recipient($patient, (string) $get('signer'), $channel)
                                ?? ($channel === 'email' ? 'Manca l\'indirizzo email' : 'Manca il cellulare'))
                            ->all()
                        : [])
                    ->default('email')
                    ->visible(fn (Get $get) => filled($get('patient_id')))
                    ->required(),
                Text::make(new HtmlString('<strong>Documenti da firmare · '.count($arguments['forms'] ?? []).'</strong><br>'
                    .collect($arguments['forms'] ?? [])->map(fn (string $key) => e(FormDocuments::find($key)['name'] ?? $key))->join('<br>'))),
            ])
            ->modalSubmitActionLabel('Invia')
            ->modalCancelActionLabel('Annulla')
            ->action(function (array $data, array $arguments, Action $action): void {
                $patient = Patient::findOrFail($data['patient_id']);
                abort_unless(auth()->user()->can('view', $patient), 403);

                try {
                    $url = RemoteSigning::send($patient, (array) ($arguments['forms'] ?? []), (string) $data['signer'], (string) $data['channel']);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                    $action->halt();

                    return;
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();
                    $action->halt();

                    return;
                }

                $this->deselectAllTableRecords();

                if ($url === null) {
                    Notification::make()->title('Documenti inviati per email')
                        ->body('Il link è stato inviato a '.RemoteSigning::recipient($patient, (string) $data['signer'], 'email').' e vale '.SignatureRequest::DAYS.' giorni.')
                        ->success()->send();

                    return;
                }

                Notification::make()->title('Messaggio WhatsApp pronto')
                    ->body('Apri WhatsApp e invia il messaggio. Il link vale '.SignatureRequest::DAYS.' giorni.')
                    ->success()
                    ->persistent()
                    ->actions([Action::make('openWhatsapp')->label('Apri WhatsApp')->button()->url($url, shouldOpenInNewTab: true)])
                    ->send();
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
                'url' => route('filament.gestionale.forms.pdf', ['form' => $formKey($record)]),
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
                    ->action(fn () => $this->replaceMountedAction('sendForSignature', ['forms' => [$formKey($record)]])),
            ]);
    }

    /** "Genera modulistica": patient, who signs, the forms; downloads the PDF. */
    public function generateAction(): Action
    {
        return Action::make('generate')
            ->modalHeading(new HtmlString('<span class="gest-modal-eyebrow">Modulistica</span>Genera modulistica'))
            ->modalDescription(function (Action $action): string {
                $patient = Patient::find($action->getRawData()['patient_id'] ?? null);

                return $patient
                    ? 'Documenti per '.FormDocuments::patientLabel($patient).'. Controlla i dati, poi conferma.'
                    : 'Scegli il paziente, controlla i dati, poi conferma.';
            })
            ->modalWidth(Width::TwoExtraLarge)
            ->extraModalWindowAttributes(['class' => 'gest-generate-modal'])
            ->schema(fn (array $arguments) => [
                Select::make('patient_id')
                    ->label('Paziente')
                    ->placeholder('Cerca paziente...')
                    ->options(fn () => Patient::query()
                        ->orderBy('last_name')->orderBy('first_name')
                        ->get()
                        ->mapWithKeys(fn (Patient $patient) => [$patient->id => FormDocuments::patientLabel($patient)]))
                    ->searchable()
                    ->default(fn () => Patient::whereKey($this->patient)->value('id'))
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('signer', filled($state) ? 'patient' : null))
                    ->required(fn (Get $get) => ! $get('blank')),
                Section::make('Firmatari')
                    ->schema([
                        Select::make('signer')
                            ->label('Chi firma')
                            ->options(fn (Get $get) => ($patient = Patient::find($get('patient_id'))) ? FormDocuments::signerOptions($patient) : [])
                            ->default(fn () => Patient::whereKey($this->patient)->exists() ? 'patient' : null)
                            ->selectablePlaceholder(false)
                            ->live()
                            ->required(fn (Get $get) => ! $get('blank')),
                    ])
                    ->visible(fn (Get $get) => filled($get('patient_id')) && ! $get('blank'))
                    ->extraAttributes(['class' => 'gest-signers']),
                Grid::make(2)
                    ->schema([
                        Text::make('Documenti da generare · '.count($arguments['forms'] ?? []))->weight('medium'),
                        Checkbox::make('blank')
                            ->label('Genera vuoti')
                            ->hintIcon(Heroicon::InformationCircle, tooltip: 'Documenti senza i dati del paziente, da compilare a mano.')
                            ->hintColor('gray')
                            ->live()
                            ->extraFieldWrapperAttributes(['class' => 'gest-generate-blank']),
                    ])
                    ->extraAttributes(['class' => 'gest-generate-docs-head']),
                View::make('filament.gestionale.generate-documents')
                    ->viewData(fn (Get $get) => [
                        'documents' => collect($arguments['forms'] ?? [])
                            ->map(fn (string $key) => [
                                'name' => FormDocuments::find($key)['name'] ?? $key,
                                'url' => route('filament.gestionale.forms.pdf', array_filter([
                                    'form' => $key,
                                    'patient' => $get('blank') ? null : $get('patient_id'),
                                    'signer' => $get('blank') ? null : $get('signer'),
                                    'blank' => $get('blank') ? 1 : null,
                                ])),
                            ])->all(),
                    ]),
            ])
            ->modalSubmitActionLabel('Genera PDF')
            ->modalCancelActionLabel('Annulla')
            ->action(function (array $data, array $arguments) {
                $blank = (bool) ($data['blank'] ?? false);
                $patient = $blank ? null : Patient::findOrFail($data['patient_id']);

                if ($patient) {
                    abort_unless(auth()->user()->can('view', $patient), 403);
                }

                $forms = array_values(array_filter($arguments['forms'] ?? [], fn ($key) => is_string($key) && self::isReady($key)));
                abort_if($forms === [], 404);

                $pdf = FormDocuments::generate($forms, $patient, $data['signer'] ?? null, $blank);
                $name = count($forms) === 1 ? FormDocuments::find($forms[0])['name'] : 'Modulistica';
                $filename = Str::slug($name.($patient ? ' '.$patient->full_name : '')).'.pdf';

                return response()->streamDownload(fn () => print ($pdf), $filename, ['Content-Type' => 'application/pdf']);
            });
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
