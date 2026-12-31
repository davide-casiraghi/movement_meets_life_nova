<?php

namespace App\Filament\Pages;

use App\Enums\ExpenseCategory;
use App\Filament\Pages\Concerns\ManagesAccountingExports;
use App\Filament\Pages\Concerns\ManagesTaxes;
use App\Enums\InvoiceType;
use App\Filament\Pages\Schemas\ExpenseForm;
use App\Filament\Pages\Schemas\SupplierInvoiceForm;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Support\ProformaActions;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\SupplierInvoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Pages\Page;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Accounting: month and year summary, tabs and the list of issued invoices.
 * Working for now: "Nuova fattura", the summary, the "Fatture Attive" list and
 * the "Proforma", "Sedute da saldare", "Spese" and "Tasse" tabs. The other tabs and the statistics are still to be built.
 */
class Contabilita extends Page implements HasTable
{
    use InteractsWithTable;
    use ManagesAccountingExports;
    use ManagesTaxes;

    protected static ?string $slug = 'contabilita';

    protected static ?string $title = 'Contabilità';

    protected static ?string $navigationLabel = 'Contabilità';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.contabilita';

    public const TABS = [
        'active' => 'Fatture Attive',
        'passive' => 'Fatture Passive',
        'proforma' => 'Proforma',
        'unpaid_sessions' => 'Sedute da saldare',
        'expenses' => 'Spese',
        'taxes' => 'Tasse',
    ];

    #[Url]
    public string $tab = 'active';

    #[Url]
    public ?int $year = null;

    /** "Sedute da saldare": order of the patients ("count" of sessions or "total" amount). */
    public string $unpaidSort = 'count';

    public int $unpaidPerPage = 10;

    public int $unpaidPage = 1;

    /** Patients whose sessions are shown ("Mostra"). */
    public array $openPatients = [];

    /** Patients showing all their sessions, the paid ones too ("Appuntamenti non pagati" unticked). */
    public array $allSessionsOf = [];

    public const UNPAID_PER_PAGE = [10, 25, 50];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Invoice::class) ?? false;
    }

    public function mount(): void
    {
        $this->year ??= (int) now()->year;

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'active';
        }
    }

    /** A new tab starts from the first page, without the search of the previous one. */
    public function updatedTab(): void
    {
        $this->tableSearch = '';
        $this->tableSort = null;
        $this->resetTable();
    }

    /** Tabs with a working list. */
    public function hasTable(): bool
    {
        return in_array($this->tab, ['active', 'passive', 'proforma', 'expenses'], true);
    }

    public function updatedUnpaidSort(): void
    {
        $this->unpaidSort = in_array($this->unpaidSort, ['count', 'total'], true) ? $this->unpaidSort : 'count';
        $this->unpaidPage = 1;
    }

    public function updatedUnpaidPerPage(): void
    {
        $this->unpaidPerPage = in_array((int) $this->unpaidPerPage, self::UNPAID_PER_PAGE, true) ? (int) $this->unpaidPerPage : 10;
        $this->unpaidPage = 1;
    }

    /**
     * Patients with sessions still to be paid, with how many and how much, in the order
     * chosen; one page of them and the number of pages.
     *
     * @return array{rows: Collection, pages: int}
     */
    public function unpaidPatients(): array
    {
        abort_unless(auth()->user()->canAccessAccounting(), 403);

        $groups = Appointment::query()->toSettle()->where('paid', false)
            ->selectRaw('patient_id, count(*) as sessions, sum(price) as amount')
            ->groupBy('patient_id')
            ->get();

        $patients = Patient::withTrashed()->whereIn('id', $groups->pluck('patient_id'))->get()->keyBy('id');

        $sorted = $groups
            ->map(fn ($group) => [
                'patient' => $patients->get($group->patient_id),
                'sessions' => (int) $group->sessions,
                'amount' => (float) $group->amount,
            ])
            ->filter(fn (array $row) => $row['patient'] !== null)
            ->sort(fn (array $a, array $b) => $this->unpaidSort === 'total'
                ? [$b['amount'], $b['sessions'], $a['patient']->full_name] <=> [$a['amount'], $a['sessions'], $b['patient']->full_name]
                : [$b['sessions'], $b['amount'], $a['patient']->full_name] <=> [$a['sessions'], $a['amount'], $b['patient']->full_name])
            ->values();

        $pages = max(1, (int) ceil($sorted->count() / $this->unpaidPerPage));
        $this->unpaidPage = min(max(1, $this->unpaidPage), $pages);

        return [
            'rows' => $sorted->forPage($this->unpaidPage, $this->unpaidPerPage)->values(),
            'pages' => $pages,
        ];
    }

    /** The sessions of an open patient: the unpaid ones, or all of them. */
    public function patientSessions(int $patientId): Collection
    {
        return Appointment::query()->toSettle()
            ->where('patient_id', $patientId)
            ->when(! in_array($patientId, $this->allSessionsOf, true), fn (Builder $query) => $query->where('paid', false))
            ->orderByDesc('starts_at')
            ->get();
    }

    /** "Mostra" / "Nascondi": opening the list of a patient's sessions is logged. */
    public function togglePatient(int $patientId): void
    {
        if (in_array($patientId, $this->openPatients, true)) {
            $this->openPatients = array_values(array_diff($this->openPatients, [$patientId]));

            return;
        }

        $patient = Patient::withTrashed()->findOrFail($patientId);
        abort_unless(auth()->user()->canAccessAccounting(), 403);

        AccessLog::record('unpaid_sessions_viewed', $patient);
        $this->openPatients[] = $patientId;
    }

    /** "Appuntamenti non pagati": unticked, the paid sessions are listed too. */
    public function toggleAllSessions(int $patientId): void
    {
        $this->allSessionsOf = in_array($patientId, $this->allSessionsOf, true)
            ? array_values(array_diff($this->allSessionsOf, [$patientId]))
            : [...$this->allSessionsOf, $patientId];
    }

    /** "Pagato" Sì / No of a session. */
    public function setPaid(int $appointmentId, bool $paid): void
    {
        $appointment = Appointment::query()->toSettle()->findOrFail($appointmentId);
        abort_unless(auth()->user()->can('update', $appointment) || auth()->user()->isAccountant(), 403);

        $appointment->update(['paid' => $paid]);

        Notification::make()
            ->title($paid ? 'Seduta segnata come pagata' : 'Seduta segnata come non pagata')
            ->success()
            ->send();
    }

    /** "+" next to the search and "Crea nuova spesa" in the empty list. */
    public function createExpenseAction(): Action
    {
        return Action::make('createExpense')
            ->label('Crea nuova spesa')
            ->authorize(fn () => auth()->user()?->can('create', Expense::class))
            ->modalHeading('Nuova Spesa')
            ->modalDescription('Aggiungi una nuova spesa allo studio')
            ->modalWidth(Width::ExtraLarge)
            ->modalSubmitActionLabel('Crea Spesa')
            ->modalCancelActionLabel('Annulla')
            ->modalFooterActionsAlignment('end')
            ->schema(ExpenseForm::schema())
            ->action(function (array $data) {
                Expense::create(ExpenseForm::attributes($data));
                Notification::make()->title('Spesa creata')->success()->send();
            });
    }

    /** "+" next to the search and "Carica fattura passiva" in the empty list. */
    public function createSupplierInvoiceAction(): Action
    {
        return Action::make('createSupplierInvoice')
            ->label('Carica fattura passiva')
            ->authorize(fn () => auth()->user()?->can('create', SupplierInvoice::class))
            ->modalHeading('Nuova fattura passiva')
            ->modalDescription('Carica il PDF della fattura di un fornitore, oppure la fattura elettronica (XML) ricevuta dallo SdI')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Salva fattura')
            ->modalCancelActionLabel('Annulla')
            ->modalFooterActionsAlignment('end')
            ->schema(SupplierInvoiceForm::schema())
            ->action(function (array $data, Action $action) {
                // The same electronic invoice twice (same supplier and number): not saved again.
                $fattura = SupplierInvoiceForm::fatturaOf($data);
                if ($fattura?->supplierVat() && $fattura->number() && SupplierInvoice::query()->where('supplier_vat', $fattura->supplierVat())->where('number', $fattura->number())->exists()) {
                    Notification::make()->title('Fattura già importata')->body("La fattura n. {$fattura->number()} di {$fattura->supplier()} è già nell'elenco.")->danger()->send();
                    $action->halt();
                }

                SupplierInvoice::create([...SupplierInvoiceForm::attributes($data), 'created_by' => auth()->id()]);
                Notification::make()->title('Fattura passiva salvata')->success()->send();
            });
    }

    /** "Come importare le fatture elettroniche": the explanation of the import, in a modal. */
    public function supplierInvoicesHelpAction(): Action
    {
        return Action::make('supplierInvoicesHelp')
            ->label('Come importare le fatture elettroniche')
            ->link()
            ->icon(Heroicon::OutlinedInformationCircle)
            ->modalHeading('Come importare le fatture elettroniche')
            ->modalDescription('Le fatture elettroniche ricevute dallo SdI, in XML o .p7m.')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalContent(view('filament.gestionale.supplier-invoices-help'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Chiudi');
    }

    /** "Scarica PDF" of a fattura passiva: the decrypted PDF. */
    public function downloadSupplierInvoice(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        abort_unless(auth()->user()->can('viewAny', SupplierInvoice::class), 403);

        return response()->streamDownload(fn () => print ($invoice->pdf()), $invoice->file_name, ['Content-Type' => 'application/pdf']);
    }

    /** "Scarica XML": the electronic invoice received from the SdI, as uploaded (XML or .p7m). */
    public function downloadSupplierInvoiceXml(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        abort_unless(auth()->user()->can('viewAny', SupplierInvoice::class) && $invoice->xml_path, 404);

        return response()->streamDownload(fn () => print ($invoice->xml()), $invoice->xml_name, ['Content-Type' => 'application/xml']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newInvoice')
                ->label('Nuova fattura')
                ->url(InvoiceResource::getUrl('create')),
            // What "Impostazioni fatturazione" does is still to be decided.
            ActionGroup::make([
                Action::make('newProforma')
                    ->label('Nuovo proforma')
                    ->url(InvoiceResource::getUrl('create-proforma')),
                Action::make('exportDocuments')
                    ->label('Esporta documenti contabili')
                    ->action(fn () => $this->openExport()),
                Action::make('invoiceSettings')
                    ->label('Impostazioni fatturazione')
                    ->action(fn () => Notification::make()->title('Impostazioni fatturazione: in arrivo')->info()->send()),
            ])
                ->icon(Heroicon::EllipsisVertical)
                ->button()
                ->hiddenLabel()
                ->label('Altre azioni')
                ->extraAttributes(['class' => 'gest-accounting-more-btn']),
        ];
    }

    public function table(Table $table): Table
    {
        return match ($this->tab) {
            'expenses' => $this->expensesTable($table),
            'passive' => $this->supplierInvoicesTable($table),
            'proforma' => $this->proformaTable($table),
            default => $this->invoicesTable($table),
        };
    }

    private function expensesTable(Table $table): Table
    {
        return $table
            ->query(Expense::query())
            ->columns([
                TextColumn::make('spent_on')
                    ->label('Data')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('description')
                    ->label('Descrizione')
                    ->searchable()
                    ->description(fn (Expense $record) => $record->notes ? str($record->notes)->limit(60) : null)
                    ->wrap(),
                TextColumn::make('vat_rate')
                    ->label('IVA')
                    ->formatStateUsing(fn ($state) => $state->value.'%'),
                TextColumn::make('amount')
                    ->label('Importo')
                    ->money('EUR', locale: 'it')
                    ->weight('bold')
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Modifica')
                        ->modalHeading('Modifica spesa')
                        ->modalWidth(Width::ExtraLarge)
                        ->modalSubmitActionLabel('Salva')
                        ->modalCancelActionLabel('Annulla')
                        ->schema(ExpenseForm::schema())
                        ->fillForm(fn (Expense $record) => ExpenseForm::fill($record))
                        ->using(fn (Expense $record, array $data) => $record->update(ExpenseForm::attributes($data))),
                    // A new expense filled as this one, dated today: change what differs and save.
                    Action::make('duplicateExpense')
                        ->label('Duplica')
                        ->icon(Heroicon::DocumentDuplicate)
                        ->authorize(fn () => auth()->user()?->can('create', Expense::class))
                        ->modalHeading('Duplica spesa')
                        ->modalDescription('Una nuova spesa uguale a questa: controlla la data e cambia quello che serve.')
                        ->modalWidth(Width::ExtraLarge)
                        ->modalSubmitActionLabel('Crea Spesa')
                        ->modalCancelActionLabel('Annulla')
                        ->modalFooterActionsAlignment('end')
                        ->schema(ExpenseForm::schema())
                        ->fillForm(fn (Expense $record) => [...ExpenseForm::fill($record), 'spent_on' => today(config('gestionale.timezone'))->format('Y-m-d')])
                        ->action(function (array $data) {
                            Expense::create(ExpenseForm::attributes($data));
                            Notification::make()->title('Spesa duplicata')->success()->send();
                        }),
                    DeleteAction::make()
                        ->label('Elimina')
                        ->modalHeading('Eliminare la spesa?'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->searchable(['description'])
            ->searchUsing(fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search) {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhereIn('category', collect(ExpenseCategory::cases())
                        ->filter(fn (ExpenseCategory $c) => str_contains(mb_strtolower($c->name()), mb_strtolower($search)))
                        ->map->value->all());
            }))
            ->defaultSort('spent_on', 'desc')
            ->searchPlaceholder('Cerca spesa...')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyState(view('filament.gestionale.expenses-empty'));
    }

    private function supplierInvoicesTable(Table $table): Table
    {
        return $table
            ->query(SupplierInvoice::query())
            ->columns([
                TextColumn::make('issued_on')
                    ->label('Data')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('supplier')
                    ->label('Fornitore')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (SupplierInvoice $record) => trim(($record->number ? 'Fattura n. '.$record->number : '').($record->xml_path ? ' · Fattura elettronica (SdI)' : ''), ' ·') ?: null)
                    ->wrap(),
                TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('file_name')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('primary')
                    ->limit(30)
                    ->tooltip(fn (SupplierInvoice $record) => 'Scarica '.$record->file_name)
                    ->action(fn (SupplierInvoice $record) => $this->downloadSupplierInvoice($record->id)),
                TextColumn::make('amount')
                    ->label('Importo')
                    ->money('EUR', locale: 'it')
                    ->weight('bold')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('downloadPdf')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->tooltip('Scarica PDF')
                    ->action(fn (SupplierInvoice $record) => $this->downloadSupplierInvoice($record->id)),
                Action::make('downloadXml')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->tooltip('Scarica XML (fattura elettronica)')
                    ->visible(fn (SupplierInvoice $record) => $record->xml_path !== null)
                    ->action(fn (SupplierInvoice $record) => $this->downloadSupplierInvoiceXml($record->id)),
                EditAction::make()
                    ->iconButton()
                    ->modalHeading('Modifica fattura passiva')
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitActionLabel('Salva')
                    ->modalCancelActionLabel('Annulla')
                    ->schema(SupplierInvoiceForm::schema(editing: true))
                    ->fillForm(fn (SupplierInvoice $record) => SupplierInvoiceForm::fill($record))
                    ->using(function (SupplierInvoice $record, array $data) {
                        $old = array_filter([$record->file_path, $record->xml_path]);
                        $record->update(SupplierInvoiceForm::attributes($data));
                        // A new file: the old ones go.
                        SupplierInvoice::disk()->delete(array_diff($old, array_filter([$record->file_path, $record->xml_path])));
                    }),
                DeleteAction::make()
                    ->iconButton()
                    ->modalHeading('Eliminare la fattura passiva?')
                    ->modalDescription('Verrà eliminato anche il PDF. Non si può annullare.'),
            ])
            ->searchable(['supplier', 'number'])
            ->searchUsing(fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->where('supplier', 'like', "%{$search}%")
                ->orWhere('number', 'like', "%{$search}%")))
            ->defaultSort('issued_on', 'desc')
            ->searchPlaceholder('Cerca fornitore o numero...')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyState(view('filament.gestionale.supplier-invoices-empty'));
    }

    private function invoicesTable(Table $table): Table
    {
        return $table
            ->query(Invoice::query()->invoices()->with('patient'))
            ->columns([
                TextColumn::make('display_number')
                    ->label('ID')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('year', $direction)->orderBy('number', $direction)),
                TextColumn::make('patient.last_name')
                    ->label('Cliente')
                    ->state(fn (Invoice $record) => $record->patient?->full_name ?? ($record->customer['name'] ?? null))
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('issued_on')
                    ->label('Data')
                    ->date('d-m-Y')
                    ->sortable(),
                TextColumn::make('paid')
                    ->label('Pagata')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'SÌ' : 'NO')
                    ->color(fn (bool $state) => $state ? 'success' : 'danger'),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('ts_status')
                    ->label('Stati')
                    ->state(fn (Invoice $record) => $record->type === InvoiceType::Health)
                    ->icon(fn (bool $state) => $state ? Heroicon::ShieldCheck : null)
                    ->color('gray')
                    ->tooltip(fn (bool $state) => $state ? 'Invio al Sistema TS: non ancora disponibile' : null),
                TextColumn::make('total')
                    ->label('Totale')
                    ->money('EUR', locale: 'it')
                    ->weight('bold')
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('openInvoicePdf')
                        ->label('Apri PDF')
                        ->icon(Heroicon::DocumentText)
                        ->url(fn (Invoice $record) => ProformaActions::invoicePdfUrl($record))
                        ->openUrlInNewTab(),
                    ProformaActions::sendInvoice('sendInvoice'),
                    // "Data incasso" decides the year and month of the revenue in "Tasse".
                    Action::make('markCollected')
                        ->label('Segna come incassata')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->visible(fn (Invoice $record) => ! $record->paid && auth()->user()->can('update', $record))
                        ->modalHeading(fn (Invoice $record) => "Fattura {$record->display_number} incassata")
                        ->modalDescription(fn (Invoice $record) => 'Totale: '.$this->money((float) $record->total))
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel('Segna come incassata')
                        ->modalCancelActionLabel('Annulla')
                        ->schema([
                            DatePicker::make('paid_on')
                                ->label('Data incasso')
                                ->helperText('Il giorno in cui hai ricevuto il pagamento: conta per le tasse.')
                                ->native(false)
                                ->displayFormat('d-m-Y')
                                ->default(fn () => today(config('gestionale.timezone'))->format('Y-m-d'))
                                ->maxDate(fn () => today(config('gestionale.timezone'))->format('Y-m-d'))
                                ->required(),
                        ])
                        ->action(function (Invoice $record, array $data): void {
                            $record->update(['paid' => true, 'paid_on' => $data['paid_on']]);
                            Notification::make()->title("Fattura {$record->display_number} segnata come incassata")->success()->send();
                        }),
                    Action::make('markToCollect')
                        ->label('Segna come da incassare')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->visible(fn (Invoice $record) => $record->paid && auth()->user()->can('update', $record))
                        ->requiresConfirmation()
                        ->modalHeading(fn (Invoice $record) => "Segnare la fattura {$record->display_number} come da incassare?")
                        ->modalDescription('La data di incasso verrà tolta e la fattura uscirà dalla stima delle tasse.')
                        ->action(function (Invoice $record): void {
                            $record->update(['paid' => false, 'paid_on' => null]);
                            Notification::make()->title("Fattura {$record->display_number} segnata come da incassare")->success()->send();
                        }),
                    // "Nuova fattura" filled as this one (number and date of today): saved only with "Crea documento".
                    Action::make('duplicateInvoice')
                        ->label('Duplica')
                        ->icon(Heroicon::DocumentDuplicate)
                        ->visible(fn () => auth()->user()->can('create', Invoice::class))
                        ->url(fn (Invoice $record) => InvoiceResource::getUrl('create', ['duplica' => $record->getKey()])),
                    // Only the last invoice of its year: the others are cancelled with a credit note.
                    DeleteAction::make('deleteInvoice')
                        ->label('Elimina')
                        ->authorize(fn () => true)
                        ->disabled(fn (Invoice $record) => ! auth()->user()->can('delete', $record))
                        ->tooltip(fn (Invoice $record) => auth()->user()->can('delete', $record) ? null : "Puoi eliminare solo l'ultima fattura dell'anno: per le altre emetti una nota di credito.")
                        ->modalHeading(fn (Invoice $record) => "Eliminare la fattura {$record->display_number}?")
                        ->modalDescription("L'eliminazione è definitiva. Il numero tornerà libero per la prossima fattura.")
                        ->action(function (Invoice $record): void {
                            abort_unless(auth()->user()->can('delete', $record), 403);
                            $record->delete();
                            Notification::make()->title("Fattura {$record->display_number} eliminata")->success()->send();
                        }),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->defaultSort('issued_on', 'desc')
            ->searchPlaceholder('Cerca cliente...')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('Nessuna fattura')
            ->emptyStateDescription('Le fatture che crei con "Nuova fattura" compariranno qui.');
    }

    private function proformaTable(Table $table): Table
    {
        return $table
            ->query(Invoice::query()->proformas()->with('patient'))
            ->columns([
                TextColumn::make('display_number')
                    ->label('ID')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('year', $direction)->orderBy('number', $direction)),
                TextColumn::make('patient.last_name')
                    ->label('Cliente')
                    ->state(fn (Invoice $record) => $record->patient?->full_name ?? ($record->customer['name'] ?? null))
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('issued_on')
                    ->label('Data')
                    ->date('d-m-Y')
                    ->description(fn (Invoice $record) => $record->due_on?->format('d-m-Y'))
                    ->sortable(),
                TextColumn::make('accepted')
                    ->label('Accettato')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'SÌ' : 'NO')
                    ->color(fn (bool $state) => $state ? 'success' : 'danger')
                    ->icon(Heroicon::ChevronDown)
                    ->iconPosition(IconPosition::After)
                    ->tooltip('Clicca per cambiare')
                    ->action(function (Invoice $record): void {
                        $record->update(['accepted' => ! $record->accepted]);
                        Notification::make()
                            ->title("Proforma {$record->display_number} ".($record->accepted ? 'accettato' : 'non accettato'))
                            ->success()
                            ->send();
                    }),
                TextColumn::make('kind')
                    ->label('Tipo')
                    ->formatStateUsing(fn () => 'Proforma')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('sent_at')
                    ->label('Stati')
                    ->state(fn (Invoice $record) => $record->sent_at !== null)
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color(fn (bool $state) => $state ? 'primary' : 'gray')
                    ->tooltip(fn (Invoice $record) => $record->sent_at
                        ? 'Inviato il '.$record->sent_at->setTimezone(config('gestionale.timezone'))->format('d-m-Y H:i')
                        : 'Non ancora inviato'),
                TextColumn::make('total')
                    ->label('Totale')
                    ->money('EUR', locale: 'it')
                    ->weight('bold')
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('openPdf')
                        ->label('Apri PDF')
                        ->icon(Heroicon::DocumentText)
                        ->url(fn (Invoice $record) => ProformaActions::pdfUrl($record))
                        ->openUrlInNewTab(),
                    ProformaActions::send('sendProforma'),
                    Action::make('duplicate')
                        ->label('Duplica')
                        ->icon(Heroicon::DocumentDuplicate)
                        ->action(fn (Invoice $record) => $this->duplicateProforma($record)),
                    DeleteAction::make()
                        ->label('Elimina')
                        ->modalHeading('Eliminare il proforma?')
                        ->successNotificationTitle('Proforma eliminato'),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->defaultSort('issued_on', 'desc')
            ->searchPlaceholder('Cerca cliente...')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyState(view('filament.gestionale.proforma-empty'));
    }

    /** "Duplica": a copy with the next number, dated today, not accepted nor sent. */
    private function duplicateProforma(Invoice $proforma): void
    {
        abort_unless($proforma->isProforma() && auth()->user()->can('create', Invoice::class), 403);

        $copy = DB::transaction(function () use ($proforma) {
            $year = (int) today()->year;
            $copy = $proforma->replicate(['sent_at']);
            $copy->fill([
                'year' => $year,
                'number' => Invoice::nextNumber($year, Invoice::KIND_PROFORMA),
                'issued_on' => today(),
                'due_on' => null,
                'accepted' => false,
            ])->save();

            foreach ($proforma->items as $item) {
                $copy->items()->create($item->replicate(['invoice_id'])->getAttributes());
            }

            return $copy;
        });

        Notification::make()->title("Proforma {$copy->display_number} creato")->body("Copia del proforma {$proforma->display_number}.")->success()->send();
    }

    /** Figures of the summary boxes, for the chosen year (and the current month). */
    public function getSummary(): array
    {
        $year = $this->year ?? (int) now()->year;
        $invoices = Invoice::query()->invoices()->issuedIn($year)->get(['type', 'total', 'paid', 'issued_on']);

        $signed = fn (Invoice $invoice) => $invoice->type->sign() * (float) $invoice->total;
        $turnover = $invoices->sum($signed);
        $paid = $invoices->where('paid', true);
        $collected = $paid->sum($signed);

        $now = now(config('gestionale.timezone'));
        $expenses = Expense::query()->whereYear('spent_on', $year)->get(['amount']);
        $supplierInvoices = SupplierInvoice::query()->whereYear('issued_on', $year)->get(['amount']);

        $month = Invoice::query()->invoices()->issuedIn((int) $now->year, (int) $now->month)->get(['type', 'total'])->sum($signed);

        return [
            'monthLabel' => ucfirst(Carbon::now(config('gestionale.timezone'))->locale('it')->translatedFormat('F Y')),
            'month' => $month,
            'documents' => $invoices->count(),
            'turnover' => $turnover,
            'toCollect' => $invoices->where('paid', false)->count(),
            'payments' => $paid->count(),
            'collected' => $collected,
            'collectedShare' => $turnover > 0 ? $collected / $turnover * 100 : 0,
            // Costs: the fatture passive and the expenses ("Extra").
            'costs' => (float) $expenses->sum('amount') + (float) $supplierInvoices->sum('amount'),
            'costItems' => $expenses->count() + $supplierInvoices->count(),
            'supplierInvoices' => $supplierInvoices->count(),
            'expenses' => $expenses->count(),
        ];
    }

    /** Years with invoices, plus the current one. */
    public function getYears(): array
    {
        return Invoice::query()->invoices()->distinct()->pluck('year')
            ->push((int) now()->year)
            ->unique()->sortDesc()->values()->all();
    }

    public function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' €';
    }
}
