<?php

namespace App\Filament\Pages\Schemas;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseVatRate;
use App\Filament\Support\FormHelpers;
use App\Models\Expense;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Modal "Nuova Spesa" / "Modifica spesa" of "Contabilità > Spese". */
class ExpenseForm
{
    public static function schema(): array
    {
        return [
            Select::make('category')
                ->label('Categoria')
                ->options(ExpenseCategory::class)
                ->placeholder('Seleziona una categoria')
                ->native()
                ->required(),
            TextInput::make('description')
                ->label('Descrizione della spesa')
                ->placeholder('Es. Affitto mensile studio, Materiali per terapie...')
                ->required()
                ->maxLength(255),
            DatePicker::make('spent_on')
                ->label('Data')
                ->native(false)
                ->displayFormat('d-m-Y')
                ->suffixIcon(Heroicon::CalendarDays)
                ->default(today())
                ->required()
                ->belowContent([
                    self::dayButton('today', 'Oggi', 0),
                    self::dayButton('yesterday', 'Ieri', 1),
                    self::dayButton('weekAgo', '7 giorni fa', 7),
                ]),
            Grid::make(2)->schema([
                TextInput::make('amount')
                    ->label('Importo')
                    ->placeholder('Es 14,00€')
                    ->required()
                    ->regex(FormHelpers::PRICE_REGEX)
                    ->validationMessages(['regex' => 'Inserisci un importo valido, es. 14,00'])
                    ->hintIcon(Heroicon::InformationCircle, tooltip: 'Quanto hai pagato, IVA inclusa.'),
                Select::make('vat_rate')
                    ->label('Aliquota IVA (%)')
                    ->options(ExpenseVatRate::class)
                    ->default(ExpenseVatRate::Ordinary->value)
                    ->native()
                    ->selectablePlaceholder(false)
                    ->required(),
            ]),
            Textarea::make('notes')
                ->label(FormHelpers::optional('Note'))
                ->placeholder('Note aggiuntive sulla spesa...')
                ->rows(2)
                ->maxLength(500)
                ->live(debounce: 500)
                ->belowContent(Schema::end([
                    Text::make(fn (Get $get) => mb_strlen((string) $get('notes')).'/500')->color('gray')->size('xs'),
                ])),
        ];
    }

    /** Values of an expense for the edit modal (amount as "14,00"). */
    public static function fill(Expense $expense): array
    {
        return [
            'category' => $expense->category?->value,
            'description' => $expense->description,
            'spent_on' => $expense->spent_on?->format('Y-m-d'),
            'amount' => FormHelpers::formatPrice($expense->amount),
            'vat_rate' => $expense->vat_rate?->value,
            'notes' => $expense->notes,
        ];
    }

    /** Form data -> model attributes. */
    public static function attributes(array $data): array
    {
        return [...$data, 'amount' => FormHelpers::parsePrice($data['amount'])];
    }

    /** "Oggi", "Ieri", "7 giorni fa": set the date picked in the calendar. */
    private static function dayButton(string $name, string $label, int $daysAgo): Action
    {
        return Action::make($name)
            ->label($label)
            ->button()
            ->color('gray')
            ->size('xs')
            ->extraAttributes(['class' => 'gest-day-button'])
            ->action(fn (Set $set) => $set('spent_on', today(config('gestionale.timezone'))->subDays($daysAgo)->format('Y-m-d')));
    }
}
