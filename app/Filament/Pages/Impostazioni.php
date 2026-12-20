<?php

namespace App\Filament\Pages;

use App\Enums\PensionFund;
use App\Filament\Pages\Concerns\ManagesCollaborators;
use App\Enums\Sex;
use App\Enums\TaxRegime;
use App\Filament\Resources\AccessLogs\AccessLogResource;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Models\AccessLog;
use App\Filament\Support\FormHelpers;
use App\Models\StudioSetting;
use App\Support\CodiceFiscale;
use App\Support\Gestionale\Studio;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;

/**
 * Impostazioni: "Dati studio" (Generali, Fiscalità), "Personalizzazioni",
 * "Collaboratori" (see ManagesCollaborators).
 * The values are read through App\Support\Gestionale\Studio.
 */
class Impostazioni extends Page implements HasTable
{
    use InteractsWithTable;
    use ManagesCollaborators;
    use WithFileUploads;

    protected static ?string $slug = 'impostazioni';

    protected static ?string $title = 'Impostazioni';

    protected static ?string $navigationLabel = 'Impostazioni';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.impostazioni';

    protected ?string $subheading = 'Configura le impostazioni del tuo account';

    /** label, icon */
    public const TABS = [
        'studio' => ['Dati studio', 'heroicon-s-home'],
        'custom' => ['Personalizzazioni', 'heroicon-s-squares-plus'],
        'team' => ['Collaboratori', 'heroicon-s-users'],
        'accessi' => ['Registro accessi', 'heroicon-s-shield-check'],
    ];

    /** The tabs this user sees: "Registro accessi" only with its permission. */
    public static function tabs(): array
    {
        return array_filter(self::TABS, fn (string $key) => $key !== 'accessi' || AccessLogResource::canViewAny(), ARRAY_FILTER_USE_KEY);
    }

    /** "Registro accessi": the table of the audit trail (read only), as in AccessLogResource. */
    public function table(Table $table): Table
    {
        return AccessLogResource::table($table->query(AccessLog::query()));
    }

    public function updatedTab(): void
    {
        if (! array_key_exists($this->tab, self::tabs())) {
            $this->tab = 'studio';
        }
    }

    public const LOGO_MAX_KB = 5120;

    public string $tab = 'studio';

    /** "general" or "fiscal", the two parts of "Dati studio". */
    public string $part = 'general';

    public bool $studioInvalid = false;

    public ?array $studio = [];

    public ?array $custom = [];

    #[Validate('nullable|image|mimes:png,jpg,jpeg|max:'.self::LOGO_MAX_KB)]
    public $logo = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageStudio() ?? false;
    }

    public function mount(): void
    {
        $this->tab = array_key_exists(request()->query('tab', ''), self::tabs()) ? request()->query('tab') : 'studio';

        $this->studioForm->fill(Studio::isSaved() ? Studio::data() : $this->studioDefaults());
        $this->customForm->fill($this->customValues());
    }

    /** First values, from config/gestionale.php and the profile of the user. */
    private function studioDefaults(): array
    {
        $config = config('gestionale.studio');
        $profile = auth()->user()->profile;

        return [
            'entity_type' => 'individual',
            'register_number' => $config['register_number'],
            'vat_number' => $config['vat_number'],
            'first_name' => $profile?->name,
            'last_name' => $profile?->surname,
            'mobile' => $config['phone'],
            'email' => $config['email'] ?: auth()->user()->email,
            'country' => 'IT',
            'street' => $config['street'],
            'city' => $config['city'],
            'province' => $config['province'],
            'postal_code' => $config['postal_code'],
            'bank_name' => Studio::invoice('bank.name'),
            'bank_holder' => Studio::invoice('bank.holder'),
            'iban' => Studio::invoice('bank.iban'),
            'bic' => Studio::invoice('bank.bic'),
            'tax_regime' => Studio::invoice('tax_regime'),
            'pension_fund' => Studio::invoice('pension_fund'),
            'stamp_amount' => (string) Studio::invoice('stamp_amount'),
            'stamp_enabled' => (bool) Studio::invoice('stamp_enabled'),
            'stamp_charged_to_issuer' => (bool) Studio::invoice('stamp_charged_to_issuer'),
            'stamp_virtual' => (bool) Studio::invoice('stamp_virtual'),
            'contribution_rate' => (string) Studio::invoice('contribution_rate'),
            'contribution_enabled' => (bool) Studio::invoice('contribution_enabled'),
            'contribution_included' => (bool) Studio::invoice('contribution_included'),
            'withholding_enabled' => (bool) Studio::invoice('withholding_enabled'),
        ];
    }

    private function customValues(): array
    {
        return [
            'show_tax_code' => (bool) Studio::get('show_tax_code', false),
            'professional_title' => Studio::get('professional_title', config('gestionale.studio.title')),
            'show_title' => (bool) Studio::get('show_title', true),
            'footer_on_proforma' => Studio::footerOnProforma(),
            'footer_text' => Studio::footerText(),
        ];
    }

    // ── Dati studio ──────────────────────────────────────────────────────

    public function studioForm(Schema $schema): Schema
    {
        $isCompany = fn (Get $get): bool => $get('entity_type') === 'company';

        return $schema
            ->statePath('studio')
            ->components([
                Group::make([
                    PatientForm::darkSection('Generali', 'Informazioni generali del professionista.', Heroicon::UserCircle)
                        ->columns(2)
                        ->schema([
                            Radio::make('entity_type')
                                ->label('Stai esercitando come:')
                                ->options(['individual' => 'Persona fisica', 'company' => 'Persona giuridica'])
                                ->inline()
                                ->required()
                                ->live()
                                ->extraAttributes(['class' => 'gest-radio-spread'])
                                ->columnSpanFull(),
                            TextInput::make('profession')
                                ->label('Professione o attività')
                                ->placeholder('Es. Fisioterapista, Cardiologo, Studio medico polispecialistico')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('register_number')
                                ->label(FormHelpers::optional('Iscrizione albo'))
                                ->placeholder('es. TSRM-PSTRP N°0')
                                ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: "Il numero di iscrizione all'albo professionale (es. Ordine TSRM e PSTRP). Compare nei moduli.")
                                ->maxLength(100),
                            TextInput::make('company_name')
                                ->label('Ragione Sociale')
                                ->required($isCompany)
                                ->visible($isCompany)
                                ->maxLength(255)
                                ->columnSpanFull(),
                            TextInput::make('tax_code')
                                ->label('Codice fiscale')
                                ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Persona fisica: 16 caratteri. Persona giuridica: 11 cifre (o 16 caratteri).')
                                ->required()
                                ->maxLength(16)
                                ->live(onBlur: true)
                                ->suffixIcon(fn (Get $get, ?string $state) => self::validTaxCode($state, $isCompany($get)) ? Heroicon::OutlinedCheckCircle : null)
                                ->suffixIconColor('success')
                                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $isCompany): void {
                                    if (! self::validTaxCode($value, $isCompany($get))) {
                                        $fail($isCompany($get) ? 'Il codice fiscale di una società ha 11 cifre (o 16 caratteri).' : 'Codice fiscale non valido.');
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state) => CodiceFiscale::normalize($state)),
                            TextInput::make('vat_number')
                                ->label('Partita IVA')
                                ->required()
                                ->maxLength(11)
                                ->live(onBlur: true)
                                ->suffixIcon(fn (?string $state) => self::validVatNumber($state) ? Heroicon::OutlinedCheckCircle : null)
                                ->suffixIconColor('success')
                                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! self::validVatNumber($value)) {
                                        $fail('La partita IVA ha 11 cifre.');
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? preg_replace('/\s+/', '', $state) : null),
                            TextInput::make('first_name')
                                ->label(fn (Get $get) => $isCompany($get) ? FormHelpers::optional('Nome') : 'Nome')
                                ->required(fn (Get $get) => ! $isCompany($get))
                                ->maxLength(255),
                            TextInput::make('last_name')
                                ->label(fn (Get $get) => $isCompany($get) ? FormHelpers::optional('Cognome') : 'Cognome')
                                ->required(fn (Get $get) => ! $isCompany($get))
                                ->maxLength(255),
                            Radio::make('sex')
                                ->label('Sesso')
                                ->options([Sex::Male->value => 'Uomo', Sex::Female->value => 'Donna'])
                                ->inline()
                                ->required(fn (Get $get) => ! $isCompany($get))
                                ->visible(fn (Get $get) => ! $isCompany($get))
                                ->extraAttributes(['class' => 'gest-radio-spread'])
                                ->columnSpanFull(),
                        ]),

                    PatientForm::darkSection('Contatti', 'Contatti della tua attività.', Heroicon::Phone)
                        ->columns(4)
                        ->schema([
                            TextInput::make('mobile')->label('Cellulare')->tel()->required()->maxLength(30),
                            TextInput::make('phone')->label('Telefono')->tel()->placeholder('(+39) 051 7575750')->maxLength(30),
                            TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
                            TextInput::make('pec')->label(FormHelpers::optional('PEC'))->email()->placeholder('esempio@mail.com')->maxLength(255),
                        ]),

                    PatientForm::darkSection('Domicilio', "Domicilio dell'attività", Heroicon::BuildingOffice2)
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 14])->schema([
                                Select::make('country')
                                    ->label('Nazione')
                                    ->options(FormHelpers::countryOptions())
                                    ->searchable()
                                    ->required()
                                    ->columnSpan(['md' => 3]),
                                TextInput::make('street')->label('Indirizzo')->required()->maxLength(255)->columnSpan(['md' => 4]),
                                TextInput::make('city')->label('Comune')->required()->maxLength(255)->columnSpan(['md' => 3]),
                                TextInput::make('province')->label('Provincia')->required()->maxLength(5)
                                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null)
                                    ->columnSpan(['md' => 2]),
                                TextInput::make('postal_code')->label('CAP')->required()->maxLength(10)->columnSpan(['md' => 2]),
                            ]),
                            Textarea::make('directions')
                                ->label('Informazioni per raggiungere lo studio')
                                ->placeholder('Es. citofono, piano, parcheggio, mezzi pubblici…')
                                ->rows(4)
                                ->maxLength(2000),
                        ]),
                ])->extraAttributes(['x-show' => "part === 'general'"]),

                Group::make([
                    PatientForm::darkSection('Coordinate bancarie', "Riferimenti bancarie dell'attività", Heroicon::BuildingLibrary)
                        ->columns(4)
                        ->schema([
                            TextInput::make('bank_name')->label(FormHelpers::optional('Nome banca'))->maxLength(255),
                            TextInput::make('bank_holder')->label(FormHelpers::optional('Intestatario'))->maxLength(255),
                            TextInput::make('iban')
                                ->label(FormHelpers::optional('IBAN'))
                                ->regex('/^[A-Za-z]{2}\d{2}[A-Za-z0-9 ]{11,40}$/')
                                ->validationMessages(['regex' => 'IBAN non valido.'])
                                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(str_replace(' ', '', $state)) : null),
                            TextInput::make('bic')
                                ->label(FormHelpers::optional('BIC/Swift'))
                                ->regex('/^[A-Za-z0-9]{8}([A-Za-z0-9]{3})?$/')
                                ->validationMessages(['regex' => 'BIC non valido.'])
                                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper($state) : null),
                        ]),

                    PatientForm::darkSection('Tassazione', 'Informazioni relative alla tua fiscalità', Heroicon::ChartBar)
                        ->columns(2)
                        ->schema([
                            Select::make('tax_regime')
                                ->label('Regime fiscale')
                                ->options(TaxRegime::class)
                                ->placeholder('Seleziona il tuo regime')
                                ->required(),
                            Select::make('pension_fund')
                                ->label('Cassa previdenziale')
                                ->options(PensionFund::class)
                                ->placeholder('Seleziona la tua cassa previdenziale'),
                            Group::make([
                                Grid::make(12)->schema([
                                    TextInput::make('stamp_amount')
                                        ->label('Marca da bollo (€)')
                                        ->regex(FormHelpers::PRICE_REGEX)
                                        ->validationMessages(['regex' => 'Inserisci un importo valido, es. 2,00'])
                                        ->required(fn (Get $get) => (bool) $get('stamp_enabled'))
                                        ->disabled(fn (Get $get) => ! $get('stamp_enabled'))
                                        ->dehydrated()
                                        ->helperText('Applicare se la prestazione supera i 77,47 €')
                                        ->columnSpan(9),
                                    Toggle::make('stamp_enabled')->label('Applica')->live()->inline(false)->columnSpan(3),
                                ]),
                                Checkbox::make('stamp_charged_to_issuer')->label('A mio carico (non la addebito al paziente)'),
                            ]),
                            Grid::make(12)->schema([
                                TextInput::make('contribution_rate')
                                    ->label('Rivalsa/Contributo Integrativo (%)')
                                    ->regex('/^\d{1,2}([.,]\d{1,2})?$/')
                                    ->validationMessages(['regex' => 'Inserisci una percentuale valida, es. 4'])
                                    ->required(fn (Get $get) => (bool) $get('contribution_enabled'))
                                    ->disabled(fn (Get $get) => ! $get('contribution_enabled'))
                                    ->dehydrated()
                                    ->columnSpan(9),
                                Toggle::make('contribution_enabled')->label('Applica')->live()->inline(false)->columnSpan(3),
                            ]),
                            Group::make([
                                Checkbox::make('stamp_virtual')
                                    ->label('Marca da bollo assolta in maniera virtuale')
                                    ->hintIcon(Heroicon::InformationCircle, tooltip: "Se paghi l'imposta di bollo in modo virtuale (autorizzazione dell'Agenzia delle Entrate) invece di applicare il contrassegno sulla fattura."),
                                Checkbox::make('contribution_included')->label('Includi la rivalsa/contributo nel prezzo della prestazione.'),
                                Checkbox::make('withholding_enabled')->label("Attiva ritenuta d'acconto"),
                            ])->columnSpanFull(),
                        ]),
                ])->extraAttributes(['x-show' => "part === 'fiscal'", 'x-cloak' => true]),
            ]);
    }

    public static function validTaxCode(mixed $value, bool $company): bool
    {
        $code = CodiceFiscale::normalize(is_string($value) ? $value : null) ?? '';

        return $company
            ? CodiceFiscale::isValidCompany($code) || CodiceFiscale::isValidIndividual($code)
            : CodiceFiscale::isValidIndividual($code);
    }

    public static function validVatNumber(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{11}$/', preg_replace('/\s+/', '', $value)) === 1;
    }

    public function saveStudio(): void
    {
        try {
            $data = $this->studioForm->getState();
        } catch (ValidationException $exception) {
            $this->studioInvalid = true;
            $this->part = $this->partWithErrors(array_keys($exception->errors()));

            throw $exception;
        }

        $this->studioInvalid = false;

        if (($data['entity_type'] ?? null) === 'company') {
            $data['sex'] = null;
        } else {
            $data['company_name'] = null;
        }

        $this->store($data);

        Notification::make()->title('Dati salvati')->success()->send();
    }

    /** Shows the part ("Generali" or "Fiscalità") with the first error. */
    private function partWithErrors(array $keys): string
    {
        $fiscal = ['bank_name', 'bank_holder', 'iban', 'bic', 'tax_regime', 'pension_fund', 'stamp_amount', 'contribution_rate'];

        foreach ($keys as $key) {
            if (! in_array(str_replace('studio.', '', $key), $fiscal, true)) {
                return 'general';
            }
        }

        return $keys ? 'fiscal' : $this->part;
    }

    /** Merges $values into the saved settings. */
    private function store(array $values): void
    {
        $setting = StudioSetting::query()->first() ?? new StudioSetting;
        $setting->data = array_merge($setting->data ?? [], $values);
        $setting->updated_by = auth()->id();
        $setting->save();
    }

    // ── Personalizzazioni ────────────────────────────────────────────────

    public function customForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('custom')
            ->components([
                Toggle::make('show_tax_code')
                    ->label('Mostra codice fiscale in fattura')
                    ->extraFieldWrapperAttributes(['class' => 'gest-setting-row']),
                TextInput::make('professional_title')
                    ->label('Titolo professionale')
                    ->placeholder('Es. Dott./Dott.ssa')
                    ->required(fn (Get $get) => (bool) $get('show_title'))
                    ->maxLength(50)
                    ->suffixAction(
                        Action::make('toggleTitle')
                            ->icon(fn (Get $get) => $get('show_title') ? Heroicon::Eye : Heroicon::EyeSlash)
                            ->tooltip(fn (Get $get) => $get('show_title') ? 'Mostrato in fattura: clic per nasconderlo' : 'Nascosto in fattura: clic per mostrarlo')
                            ->action(fn (Get $get, Set $set) => $set('show_title', ! $get('show_title'))),
                    ),
                Hidden::make('show_title'),
                View::make('filament.gestionale.settings-central-texts'),
                Toggle::make('footer_on_proforma')
                    ->label('Applica footer ai proforma')
                    ->extraFieldWrapperAttributes(['class' => 'gest-setting-row']),
                Textarea::make('footer_text')
                    ->label('Testo footer')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000),
            ]);
    }

    public function saveCustom(): void
    {
        $data = $this->customForm->getState();

        $this->store([
            'show_tax_code' => (bool) $data['show_tax_code'],
            'professional_title' => $data['professional_title'],
            'show_title' => (bool) $data['show_title'],
            'footer_on_proforma' => (bool) $data['footer_on_proforma'],
            'footer_text' => $data['footer_text'],
        ]);

        Notification::make()->title('Personalizzazioni salvate')->success()->send();
    }

    public function setHideRevenueSummary(bool $hide): void
    {
        $this->store(['hide_revenue_summary' => $hide]);

        Notification::make()->title('Impostazione salvata')->success()->send();
    }

    // Logo

    public function updatedLogo(): void
    {
        $this->validateOnly('logo');

        $old = Studio::setting()->logo_path;
        $path = $this->logo->storeAs('gestionale', 'logo-'.now()->format('YmdHis').'.'.$this->logo->extension(), Studio::LOGO_DISK);

        $setting = StudioSetting::query()->first() ?? new StudioSetting(['data' => []]);
        $setting->logo_path = $path;
        $setting->updated_by = auth()->id();
        $setting->save();

        if ($old && $old !== $path) {
            Storage::disk(Studio::LOGO_DISK)->delete($old);
        }

        $this->logo = null;

        Notification::make()->title('Logo salvato')->success()->send();
    }

    public function removeLogo(): void
    {
        $setting = StudioSetting::query()->first();

        if ($setting?->logo_path) {
            Storage::disk(Studio::LOGO_DISK)->delete($setting->logo_path);
            $setting->logo_path = null;
            $setting->save();
        }

        Notification::make()->title('Logo rimosso')->success()->send();
    }

    // "Testo centrale" (the "dicitura" proposed in a new invoice)

    /** @return list<array{name: string, text: string, default: bool}> */
    public function getCentralTexts(): array
    {
        return array_values(Studio::invoice('central_texts') ?? []);
    }

    public function centralTextAction(): Action
    {
        return Action::make('centralText')
            ->label('Aggiungi')
            ->modalHeading(fn (array $arguments) => isset($arguments['index']) ? 'Modifica testo centrale' : 'Nuovo testo centrale')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Salva')
            ->fillForm(function (array $arguments): array {
                $text = $this->getCentralTexts()[$arguments['index'] ?? -1] ?? null;

                return [
                    'name' => $text['name'] ?? 'Dicitura personalizzata '.(count($this->getCentralTexts()) + 1),
                    'text' => $text['text'] ?? '',
                    'default' => (bool) ($text['default'] ?? $this->getCentralTexts() === []),
                ];
            })
            ->schema([
                TextInput::make('name')->label('Nome')->required()->maxLength(100),
                Textarea::make('text')->label('Testo')->required()->rows(5)->maxLength(1000),
                Toggle::make('default')->label('Predefinito (proposto nelle nuove fatture)'),
            ])
            ->action(function (array $data, array $arguments): void {
                $texts = $this->getCentralTexts();
                $item = ['name' => trim($data['name']), 'text' => trim($data['text']), 'default' => (bool) $data['default']];
                $index = $arguments['index'] ?? null;

                if ($index !== null && isset($texts[$index])) {
                    $texts[$index] = $item;
                } else {
                    $texts[] = $item;
                    $index = array_key_last($texts);
                }

                if ($item['default']) {
                    foreach ($texts as $i => $text) {
                        $texts[$i]['default'] = $i === $index;
                    }
                }

                $this->store(['central_texts' => array_values($texts)]);

                Notification::make()->title('Testo centrale salvato')->success()->send();
            });
    }

    public function deleteCentralTextAction(): Action
    {
        return Action::make('deleteCentralText')
            ->requiresConfirmation()
            ->modalHeading('Eliminare il testo centrale?')
            ->modalDescription(fn (array $arguments) => '"'.($this->getCentralTexts()[$arguments['index'] ?? -1]['name'] ?? '').'" non sarà più proposto nelle nuove fatture. Le fatture già create non cambiano.')
            ->modalSubmitActionLabel('Elimina')
            ->color('danger')
            ->action(function (array $arguments): void {
                $texts = $this->getCentralTexts();
                unset($texts[$arguments['index'] ?? -1]);

                $this->store(['central_texts' => array_values($texts)]);

                Notification::make()->title('Testo centrale eliminato')->success()->send();
            });
    }

    public function setDefaultCentralText(int $index): void
    {
        $texts = $this->getCentralTexts();

        if (! isset($texts[$index])) {
            return;
        }

        foreach ($texts as $i => $text) {
            $texts[$i]['default'] = $i === $index;
        }

        $this->store(['central_texts' => $texts]);
    }

    public function getLogoPreview(): ?string
    {
        return Studio::logoDataUri();
    }
}
