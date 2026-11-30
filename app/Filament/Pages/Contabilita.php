<?php

namespace App\Filament\Pages;

use App\Enums\ExpenseCategory;
use App\Enums\InvoiceType;
use App\Filament\Pages\Schemas\ExpenseForm;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Expense;
use App\Models\Invoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * Accounting: month and year summary, tabs and the list of issued invoices.
 * Working for now: "Nuova fattura", the summary, the "Fatture Attive" list and
 * the "Spese" tab. The other tabs and the statistics are still to be built.
 */
class Contabilita extends Page implements HasTable
{
    use InteractsWithTable;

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
    ];

    #[Url]
    public string $tab = 'active';

    #[Url]
    public ?int $year = null;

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
        return in_array($this->tab, ['active', 'expenses'], true);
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newInvoice')
                ->label('Nuova fattura')
                ->url(InvoiceResource::getUrl('create')),
        ];
    }

    public function table(Table $table): Table
    {
        return $this->tab === 'expenses' ? $this->expensesTable($table) : $this->invoicesTable($table);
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
                EditAction::make()
                    ->iconButton()
                    ->modalHeading('Modifica spesa')
                    ->modalWidth(Width::ExtraLarge)
                    ->modalSubmitActionLabel('Salva')
                    ->modalCancelActionLabel('Annulla')
                    ->schema(ExpenseForm::schema())
                    ->fillForm(fn (Expense $record) => ExpenseForm::fill($record))
                    ->using(fn (Expense $record, array $data) => $record->update(ExpenseForm::attributes($data))),
                DeleteAction::make()
                    ->iconButton()
                    ->modalHeading('Eliminare la spesa?'),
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

    private function invoicesTable(Table $table): Table
    {
        return $table
            ->query(Invoice::query()->with('patient'))
            ->columns([
                TextColumn::make('display_number')
                    ->label('ID')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('year', $direction)->orderBy('number', $direction)),
                TextColumn::make('patient.last_name')
                    ->label('Cliente')
                    ->formatStateUsing(fn (Invoice $record) => $record->patient?->full_name)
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
            ->defaultSort('issued_on', 'desc')
            ->searchPlaceholder('Cerca cliente...')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('Nessuna fattura')
            ->emptyStateDescription('Le fatture che crei con "Nuova fattura" compariranno qui.');
    }

    /** Figures of the summary boxes, for the chosen year (and the current month). */
    public function getSummary(): array
    {
        $year = $this->year ?? (int) now()->year;
        $invoices = Invoice::query()->issuedIn($year)->get(['type', 'total', 'paid', 'issued_on']);

        $signed = fn (Invoice $invoice) => $invoice->type->sign() * (float) $invoice->total;
        $turnover = $invoices->sum($signed);
        $paid = $invoices->where('paid', true);
        $collected = $paid->sum($signed);

        $now = now(config('gestionale.timezone'));
        $expenses = Expense::query()->whereYear('spent_on', $year)->get(['amount']);

        $month = Invoice::query()->issuedIn((int) $now->year, (int) $now->month)->get(['type', 'total'])->sum($signed);

        return [
            'monthLabel' => ucfirst(Carbon::now(config('gestionale.timezone'))->locale('it')->translatedFormat('F Y')),
            'month' => $month,
            'documents' => $invoices->count(),
            'turnover' => $turnover,
            'toCollect' => $invoices->where('paid', false)->count(),
            'payments' => $paid->count(),
            'collected' => $collected,
            'collectedShare' => $turnover > 0 ? $collected / $turnover * 100 : 0,
            'costs' => (float) $expenses->sum('amount'),
            'costItems' => $expenses->count(),
            'expenses' => $expenses->count(),
        ];
    }

    /** Years with invoices, plus the current one. */
    public function getYears(): array
    {
        return Invoice::query()->distinct()->pluck('year')
            ->push((int) now()->year)
            ->unique()->sortDesc()->values()->all();
    }

    public function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' €';
    }
}
