<?php

namespace App\Filament\Resources\RsaFacilities;

use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Resources\RsaFacilities\Pages\CreateRsaFacility;
use App\Filament\Resources\RsaFacilities\Pages\EditRsaFacility;
use App\Filament\Resources\RsaFacilities\Pages\ListRsaFacilities;
use App\Filament\Support\FormHelpers;
use App\Models\RsaFacility;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * "Clienti › Anagrafica RSA" (second tab of Clienti, next to Pazienti): the RSA where the
 * physiotherapist works by the hour, with what their monthly electronic invoice needs.
 */
class RsaFacilityResource extends Resource
{
    protected static ?string $model = RsaFacility::class;

    protected static ?string $slug = 'clienti/rsa';

    protected static ?string $modelLabel = 'RSA';

    protected static ?string $pluralModelLabel = 'RSA';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static bool $shouldRegisterNavigation = false;

    public const RECIPIENT_HELP = 'Codice destinatario o PEC: ne basta uno, quindi chiedi alla RSA quale usa. '
        .'Codice destinatario: sono 7 caratteri, ed è il caso più comune. '
        .'PEC: inserisci 0000000 come codice e compila il campo PEC. '
        .'RSA pubblica (ASL, Comune): serve il Codice Univoco Ufficio di 6 caratteri, con formato FPA12. Chiedi anche se serve il CIG.';

    public static function form(Schema $schema): Schema
    {
        $isPa = fn (Get $get) => $get('client_type') === 'public_administration';

        return $schema
            ->columns(1)
            ->components([
                PatientForm::darkSection('Dati RSA', 'Intestazione della fattura', Heroicon::BuildingOffice2)
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')->label('Nome / Ragione sociale')->required()->maxLength(150)->columnSpan(2),
                        Toggle::make('is_active')->label('Attiva')->default(true)->inline(false)
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Una RSA non attiva resta nelle giornate e nelle fatture passate, ma non si può più scegliere.'),
                        TextInput::make('vat_number')->label(FormHelpers::optional('Partita IVA'))->maxLength(20),
                        TextInput::make('fiscal_code')->label(FormHelpers::optional('Codice fiscale'))->maxLength(20)
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null),
                        TextInput::make('phone')->label(FormHelpers::optional('Telefono'))->tel()->maxLength(30),
                        TextInput::make('address')->label('Indirizzo')->required()->maxLength(255)->columnSpan(2),
                        TextInput::make('email')->label(FormHelpers::optional('Email'))->email()->maxLength(255),
                        TextInput::make('postal_code')->label('CAP')->required()->maxLength(10),
                        TextInput::make('city')->label('Città')->required()->maxLength(100),
                        TextInput::make('province')->label('Provincia')->placeholder('Es. MI')->required()->maxLength(2)
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null),
                    ]),

                PatientForm::darkSection('Fatturazione elettronica', 'Dove lo SdI recapita la fattura', Heroicon::PaperAirplane)
                    ->columns(3)
                    ->schema([
                        Select::make('client_type')
                            ->label('Tipo cliente')
                            ->options(RsaFacility::CLIENT_TYPES)
                            ->default('private')
                            ->selectablePlaceholder(false)
                            ->live()
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Specifica la tipologia di cliente.')
                            ->required(),
                        TextInput::make('recipient_code')
                            ->label('Codice destinatario')
                            ->placeholder(fn (Get $get) => $isPa($get) ? 'Es. UFXXXX' : 'Es. 0000000')
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: self::RECIPIENT_HELP)
                            ->required()
                            ->rule(fn (Get $get) => $isPa($get) ? 'regex:/^[A-Za-z0-9]{6}$/' : 'regex:/^[A-Za-z0-9]{7}$/')
                            ->validationMessages(['regex' => 'Il codice destinatario contiene 6 caratteri per la PA e 7 per i privati.'])
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null),
                        TextInput::make('pec')
                            ->label(fn (Get $get) => $get('recipient_code') === '0000000' ? 'PEC destinatario' : FormHelpers::optional('PEC destinatario'))
                            ->placeholder('destinatario@pec.it')
                            ->email()
                            ->maxLength(255)
                            // With 0000000 the SdI delivers to the PEC.
                            ->required(fn (Get $get) => $get('recipient_code') === '0000000')
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Indirizzo di posta elettronica certificata del destinatario.'),
                        TextInput::make('cig')
                            ->label(FormHelpers::optional('CIG'))
                            ->maxLength(15)
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: "Codice Identificativo di Gara: chiedi all'ente se serve.")
                            ->visible($isPa)
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null),
                    ]),

                PatientForm::darkSection('Tariffa e fattura', 'Come si calcola e cosa scrive la fattura del mese', Heroicon::Banknotes)
                    ->columns(3)
                    ->schema([
                        TextInput::make('hourly_rate')
                            ->label('Tariffa oraria (€)')
                            ->numeric()
                            ->minValue(0.01)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('full_day_hours')
                            ->label(FormHelpers::optional('Ore di una giornata intera'))
                            ->numeric()->minValue(0.5)->maxValue(24)->step(0.25)
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Se la compili, nelle Giornate RSA puoi scegliere "Giornata intera" invece di scrivere le ore. Puoi decidere più avanti.'),
                        TextInput::make('half_day_hours')
                            ->label(FormHelpers::optional('Ore di una mezza giornata'))
                            ->numeric()->minValue(0.5)->maxValue(24)->step(0.25)
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'Se la compili, nelle Giornate RSA puoi scegliere "Mezza giornata" invece di scrivere le ore. Puoi decidere più avanti.'),
                        Select::make('default_break_minutes')
                            ->label('Pausa predefinita')
                            ->options(\App\Models\RsaDay::breakOptions())
                            ->selectablePlaceholder(false)
                            ->default(RsaFacility::DEFAULT_BREAK)
                            ->required()
                            ->hintIcon(Heroicon::QuestionMarkCircle, tooltip: 'La pausa pranzo che di solito fai in questa RSA, non pagata: compila da sola la "Pausa" delle nuove giornate. Es. 1 h se lavori 9-13 e 14-18.'),
                        TextInput::make('invoice_description')
                            ->label('Descrizione in fattura')
                            ->default(RsaFacility::DEFAULT_DESCRIPTION)
                            ->required()
                            ->maxLength(500)
                            ->helperText(new HtmlString('{mese}, {anno} e {ore} diventano il mese, l’anno e le ore della fattura. <strong>Non inserire nomi o dati dei pazienti.</strong>'))
                            ->columnSpanFull(),
                        Toggle::make('inps_contribution')
                            ->label('Addebita la rivalsa INPS 4%')
                            ->helperText('Puoi addebitarla se sei iscritto alla Gestione separata. È facoltativa e conta come compenso tassabile, quindi concordala prima con la RSA.')
                            ->columnSpanFull(),
                        ColorPicker::make('color')
                            ->label('Colore nel calendario')
                            ->default(RsaFacility::DEFAULT_COLOR)
                            ->required(),
                        Textarea::make('notes')->label(FormHelpers::optional('Note'))->rows(2)->maxLength(2000)->columnSpan(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('RSA')
                    ->weight('medium')
                    ->searchable()
                    ->sortable()
                    ->description(fn (RsaFacility $record) => $record->fullAddress()),
                TextColumn::make('client_type')
                    ->label('Tipo cliente')
                    ->formatStateUsing(fn (string $state) => RsaFacility::CLIENT_TYPES[$state] ?? $state)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('recipient_code')
                    ->label('Codice destinatario / PEC')
                    ->state(fn (RsaFacility $record) => $record->recipient_code === '0000000' && $record->pec ? $record->pec : $record->recipient_code),
                TextColumn::make('hourly_rate')
                    ->label('Tariffa oraria')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, ',', '.').' €')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Stato')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Attiva' : 'Non attiva')
                    ->badge()
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
            ])
            ->recordUrl(fn (RsaFacility $record) => static::getUrl('edit', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    // With days it stays (they and their invoices refer to it): "Attiva" off instead.
                    DeleteAction::make()
                        ->modalHeading(fn (RsaFacility $record) => "Eliminare {$record->name}?")
                        ->disabled(fn (RsaFacility $record) => $record->isInUse())
                        ->tooltip(fn (RsaFacility $record) => $record->isInUse() ? 'Ha delle giornate o delle fatture: invece di eliminarla, togli "Attiva" nella sua scheda.' : null),
                ])->icon(Heroicon::EllipsisVertical)->color('gray'),
            ])
            ->emptyStateHeading('Nessuna RSA')
            ->emptyStateDescription('Aggiungi le RSA dove lavori per segnare le giornate e fatturarle ogni mese.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRsaFacilities::route('/'),
            'create' => CreateRsaFacility::route('/nuova'),
            'edit' => EditRsaFacility::route('/{record}/modifica'),
        ];
    }
}
