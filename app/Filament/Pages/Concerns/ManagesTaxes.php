<?php

namespace App\Filament\Pages\Concerns;

use App\Enums\PensionFund;
use App\Enums\TaxRegime;
use App\Filament\Support\FormHelpers;
use App\Models\Invoice;
use App\Models\StudioSetting;
use App\Services\Gestionale\InvoiceCalculator;
use App\Services\Gestionale\TaxEstimate;
use App\Support\Gestionale\Studio;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/** "Contabilità > Tasse": estimate of taxes and contributions of the chosen year, and its parameters. */
trait ManagesTaxes
{
    /** Rates, in %, and amounts typed by the user; kept by year in the settings (key "taxes"). */
    private const TAX_RATES = ['coefficient', 'substitute_rate', 'inps_rate'];

    private const TAX_AMOUNTS = ['other_revenue', 'contributions_paid', 'inps_advances', 'tax_advances'];

    /** "Il tuo obiettivo": what the owner needs, by month or by year (key "tax_plan" of the settings). */
    private const PLAN_DEFAULTS = ['fixed' => 0, 'variable' => 0, 'savings' => 0, 'holidays' => 0, 'business' => 0, 'hourly_rate' => 0, 'weeks' => 46];

    /** The estimate only knows the regime forfettario with the INPS Gestione Separata. */
    public function taxesSupported(): bool
    {
        return self::enumValue(Studio::invoice('tax_regime')) === TaxRegime::FlatRate->value
            && self::enumValue(Studio::invoice('pension_fund')) === PensionFund::InpsSeparate->value;
    }

    /** @return array<string, mixed> */
    public function getTaxes(): array
    {
        abort_unless(auth()->user()->canAccessAccounting(), 403);

        $year = $this->taxYear();
        $parameters = $this->taxParameters($year);

        // By the date of the payment (regime di cassa), whatever the year of the invoice. The stamp
        // and the INPS rivalsa charged to the customer are revenue too; the VAT is not.
        $months = array_fill(1, 12, 0.0);
        Invoice::query()->invoices()->where('paid', true)
            ->where(fn ($query) => $query->whereYear('paid_on', $year)
                ->orWhere(fn ($query) => $query->whereNull('paid_on')->whereYear('issued_on', $year)))
            ->get(['type', 'total', 'vat_amount', 'paid_on', 'issued_on'])
            ->each(function (Invoice $invoice) use (&$months) {
                $months[($invoice->paid_on ?? $invoice->issued_on)->month] += $invoice->type->sign() * ((float) $invoice->total - (float) $invoice->vat_amount);
            });

        $invoiced = array_sum($months);
        $caps = config('gestionale.taxes.inps_income_cap');
        $estimate = TaxEstimate::calculate($invoiced + $parameters['other_revenue'], $parameters, self::ofYear($caps, $year));
        $limits = self::ofYear(config('gestionale.taxes.limits'), $year);

        $unpaid = Invoice::query()->invoices()->where('paid', false)->issuedIn($year)->get(['type', 'total']);

        return [
            'year' => $year,
            'saved' => $this->taxParametersSaved($year),
            'capKnown' => array_key_exists($year, $caps),
            'parameters' => $parameters,
            'invoiced' => $invoiced,
            'estimate' => $estimate,
            'limits' => $limits,
            'limitShare' => $estimate['revenue'] / $limits['limit'] * 100,
            'unpaid' => $unpaid->count(),
            'unpaidAmount' => $unpaid->sum(fn (Invoice $invoice) => $invoice->type->sign() * (float) $invoice->total),
            'months' => collect($months)->filter(fn (float $amount) => abs($amount) >= 0.005)->map(fn (float $amount, int $month) => [
                'label' => ucfirst(Carbon::create($year, $month)->locale('it')->translatedFormat('F')),
                'revenue' => $amount,
                'setAside' => $amount * $estimate['set_aside_share'] / 100,
            ])->values()->all(),
        ];
    }

    /** "Parametri": rates and what was paid with the F24, for the chosen year. */
    public function taxParametersAction(): Action
    {
        return Action::make('taxParameters')
            ->label('Parametri')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->authorize(fn () => auth()->user()?->canAccessAccounting())
            ->modalHeading(fn () => 'Parametri per il '.$this->taxYear())
            ->modalDescription('Valgono solo per questo anno. Se non sei sicuro di un valore, chiedi al commercialista.')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Salva')
            ->modalCancelActionLabel('Annulla')
            ->modalFooterActionsAlignment('end')
            ->fillForm(function (): array {
                $parameters = $this->taxParameters($this->taxYear());

                return [...self::typed($parameters), 'first_year' => (bool) $parameters['first_year']];
            })
            ->schema([
                Grid::make(3)->schema([
                    self::rate('coefficient', 'Coefficiente (%)', 'Quota degli incassi su cui si calcolano tasse e contributi. Per le professioni sanitarie è il 78%.'),
                    self::rate('substitute_rate', 'Imposta sostitutiva (%)', '15%, oppure 5% nei primi cinque anni di attività se hai i requisiti.'),
                    self::rate('inps_rate', 'Aliquota INPS (%)', "Gestione Separata 2026: 26,07%, oppure 24% se hai anche un'altra previdenza obbligatoria o una pensione."),
                ]),
                Toggle::make('first_year')
                    ->label('Primo anno di attività')
                    ->helperText("Nel primo anno non si versano acconti: a giugno dell'anno dopo arrivano insieme saldo e primo acconto, quindi conviene mettere da parte di più."),
                self::amount('other_revenue', 'Altri incassi dell\'anno', 'Compensi della stessa partita IVA che non risultano dalle fatture del gestionale, per esempio quelli fatturati altrove.'),
                self::amount('contributions_paid', 'Contributi INPS versati nell\'anno', 'Tutti quelli pagati con F24 in questo anno: saldo dell\'anno prima e acconti. Riducono il reddito tassato.'),
                Grid::make(2)->schema([
                    self::amount('inps_advances', 'Di cui acconti INPS per quest\'anno', 'Si tolgono dal saldo INPS.')
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (InvoiceCalculator::number($value) > InvoiceCalculator::number($get('contributions_paid'))) {
                                $fail('Gli acconti non possono superare i contributi versati nell\'anno.');
                            }
                        }),
                    self::amount('tax_advances', 'Acconti imposta sostitutiva versati', 'Quelli per quest\'anno. Si tolgono dal saldo.'),
                ]),
            ])
            ->action(function (array $data): void {
                $taxes = Studio::get('taxes', []);
                $taxes[$this->taxYear()] = [
                    ...self::numbers($data, [...self::TAX_RATES, ...self::TAX_AMOUNTS]),
                    'first_year' => (bool) $data['first_year'],
                ];
                self::storeSetting('taxes', $taxes);

                Notification::make()->title('Parametri salvati')->success()->send();
            });
    }

    /** The private budget of the owner: not for the accountant. */
    public function canSeeTaxPlan(): bool
    {
        return auth()->user()?->canManageStudio() ?? false;
    }

    /**
     * How much to collect, and how many hours to work, to reach the goal; at 5% and at 15%.
     *
     * @return array{net: float, plan: array<string, float>, columns: array<int, array<string, float|null>>}|null  null: goal not set yet
     */
    public function getTaxPlan(): ?array
    {
        abort_unless($this->canSeeTaxPlan(), 403);

        $plan = $this->taxPlan();
        $net = 12 * ($plan['fixed'] + $plan['variable'] + $plan['savings']) + $plan['holidays'] + $plan['business'];

        if ($net <= 0) {
            return null;
        }

        $year = $this->taxYear();
        $parameters = $this->taxParameters($year);
        $cap = self::ofYear(config('gestionale.taxes.inps_income_cap'), $year);

        return [
            'net' => $net,
            'plan' => $plan,
            'columns' => collect([5, 15])->mapWithKeys(function (int $rate) use ($net, $plan, $parameters, $cap) {
                $rates = ['coefficient' => $parameters['coefficient'], 'inps_rate' => $parameters['inps_rate'], 'substitute_rate' => $rate];
                $revenue = TaxEstimate::revenueForNet($net, $rates, $cap);
                // The first year: nothing paid yet, so nothing deducted and no advances.
                $first = TaxEstimate::calculate($revenue, [...$rates, 'first_year' => true], $cap);
                $hours = $plan['hourly_rate'] > 0 ? $revenue / $plan['hourly_rate'] : null;

                return [$rate => [
                    'revenue' => $revenue,
                    'monthly' => $revenue / 12,
                    'taxes' => $revenue - $net,
                    'monthlyHours' => $hours !== null ? $hours / 12 : null,
                    'weeklyHours' => $hours !== null ? $hours / max(1, $plan['weeks']) : null,
                    'june' => $first['june'],
                    'november' => $first['november'],
                    'firstYearShare' => $first['set_aside_share'],
                ]];
            })->all(),
        ];
    }

    /** "Imposta obiettivo": expenses, savings and hourly rate. */
    public function taxPlanAction(): Action
    {
        return Action::make('taxPlan')
            ->label('Imposta obiettivo')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->authorize(fn () => $this->canSeeTaxPlan())
            ->modalHeading('Il tuo obiettivo')
            ->modalDescription('Quanto ti serve al netto di tasse e contributi. Il ruolo Contabile non vede questi dati.')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Salva')
            ->modalCancelActionLabel('Annulla')
            ->modalFooterActionsAlignment('end')
            ->fillForm(fn () => self::typed($this->taxPlan()))
            ->schema([
                Grid::make(3)->schema([
                    self::amount('fixed', 'Spese fisse al mese'),
                    self::amount('variable', 'Spese variabili al mese'),
                    self::amount('savings', 'Risparmio al mese'),
                ]),
                Grid::make(2)->schema([
                    self::amount('holidays', 'Vacanze all\'anno'),
                    self::amount('business', 'Costi dell\'attività all\'anno', 'Commercialista, assicurazione, Albo, trasporti: nel forfettario non si deducono.'),
                    self::amount('hourly_rate', 'Compenso all\'ora', 'Lordo. Lascia 0 per non calcolare le ore.'),
                    TextInput::make('weeks')->label('Settimane lavorate all\'anno')->required()->integer()->minValue(1)->maxValue(52),
                ]),
            ])
            ->action(function (array $data): void {
                self::storeSetting('tax_plan', self::numbers($data, array_keys(self::PLAN_DEFAULTS)));

                Notification::make()->title('Obiettivo salvato')->success()->send();
            });
    }

    /** @return array<string, float> */
    private function taxPlan(): array
    {
        return array_map('floatval', [...self::PLAN_DEFAULTS, ...Studio::get('tax_plan', [])]);
    }

    private static function storeSetting(string $key, array $value): void
    {
        $setting = StudioSetting::query()->first() ?? new StudioSetting;
        $setting->data = [...$setting->data ?? [], $key => $value];
        $setting->updated_by = auth()->id();
        $setting->save();
    }

    /** What was typed ("1.250,50"), as numbers. */
    private static function numbers(array $data, array $keys): array
    {
        return array_map(fn (mixed $value) => InvoiceCalculator::number($value), array_intersect_key($data, array_flip($keys)));
    }

    /** 26.07 -> "26,07", 78.0 -> "78", for the form fields. */
    private static function typed(array $values): array
    {
        return array_map(fn (float $value) => rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ','), $values);
    }

    private function taxYear(): int
    {
        return $this->year ?? (int) now(config('gestionale.timezone'))->year;
    }

    private function taxParametersSaved(int $year): bool
    {
        return isset(Studio::get('taxes', [])[$year]);
    }

    /**
     * Saved for the year; else the rates of the last year saved before it (or the defaults), with no amounts.
     *
     * @return array<string, float>
     */
    private function taxParameters(int $year): array
    {
        $saved = Studio::get('taxes', []);
        $previous = collect($saved)->filter(fn ($values, $savedYear) => $savedYear < $year)->sortKeys()->last() ?? [];
        $rates = array_intersect_key([...config('gestionale.taxes.defaults'), ...$previous], array_flip(self::TAX_RATES));

        return array_map('floatval', [...$rates, ...array_fill_keys(self::TAX_AMOUNTS, 0), 'first_year' => $year === config('gestionale.taxes.first_year'), ...($saved[$year] ?? [])]);
    }

    /** The value of a year, or of the closest known one: the last before it, else the first. */
    private static function ofYear(array $values, int $year): mixed
    {
        ksort($values);

        return collect($values)->filter(fn ($value, int $known) => $known <= $year)->last() ?? reset($values);
    }

    private static function enumValue(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    private static function rate(string $name, string $label, string $help): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->required()
            ->regex('/^(100([.,]0{1,2})?|\d{1,2}([.,]\d{1,2})?)$/')
            ->validationMessages(['regex' => 'Inserisci una percentuale tra 0 e 100, es. 26,07'])
            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: $help);
    }

    private static function amount(string $name, string $label, ?string $help = null): TextInput
    {
        return TextInput::make($name)
            ->label($label.' (€)')
            ->required()
            ->regex(FormHelpers::PRICE_REGEX)
            ->validationMessages(['regex' => 'Inserisci un importo valido, es. 1250,00'])
            ->helperText($help);
    }
}
