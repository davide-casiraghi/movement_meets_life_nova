<?php

namespace App\Filament\Pages;

use App\Models\ConsentType;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Modulistica > ⋮ > "Impostazioni consensi": the "Catalogo Consensi", the kinds
 * of consent the practice collects (name, description, active, required,
 * detailed explanation, display order).
 */
class ImpostazioniConsensi extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'modulistica/consensi';

    protected static ?string $title = 'Impostazioni consensi';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.impostazioni-consensi';

    public static function canAccess(): bool
    {
        return auth()->user()?->isPhysiotherapist() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Indietro')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->color('gray')
                ->url(Modulistica::getUrl()),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ConsentType::query()->ordered())
            ->heading('Catalogo Consensi')
            ->description('Gestisci le tipologie di consenso disponibili per lo studio.')
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('semibold')
                    ->description(fn (ConsentType $record) => $record->description),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->state(fn (ConsentType $record) => $record->isSystem() ? 'Sistema' : 'Personalizzato')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Sistema' ? 'primary' : 'gray')
                    ->alignCenter(),
                TextColumn::make('is_required')
                    ->label('Obbligatorio')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Sì' : 'No')
                    ->badge()
                    ->color(fn (bool $state) => $state ? 'warning' : 'gray')
                    ->alignCenter(),
                TextColumn::make('is_active')
                    ->label('Stato')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Attivo' : 'Disattivo')
                    ->badge()
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Aggiungi')
                    ->modalHeading('Nuovo tipo consenso')
                    ->modalDescription('Tipo personalizzato')
                    ->schema(self::form())
                    ->modalSubmitActionLabel('Crea')
                    ->createAnother(false)
                    ->successNotificationTitle('Tipo consenso creato')
                    ->modalWidth(Width::Large)
                    ->extraModalWindowAttributes(['class' => 'gest-consent-modal']),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Modifica')
                    ->icon(null)
                    ->button()
                    ->outlined()
                    ->size('sm')
                    ->modalHeading('Modifica tipo consenso')
                    ->modalDescription(fn (ConsentType $record) => $record->isSystem() ? 'Tipo di sistema' : 'Tipo personalizzato')
                    ->schema(self::form())
                    ->modalSubmitActionLabel('Aggiorna')
                    ->successNotificationTitle('Tipo consenso aggiornato')
                    ->modalWidth(Width::Large)
                    ->extraModalWindowAttributes(['class' => 'gest-consent-modal']),
            ])
            ->recordActionsColumnLabel('Azioni')
            ->paginated(false);
    }

    /** "Modifica tipo consenso" / "Nuovo tipo consenso". */
    private static function form(): array
    {
        $optional = fn (string $label) => new HtmlString(e($label).' <span class="gest-optional">(opzionale)</span>');

        return [
            TextInput::make('name')
                ->label('Nome')
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label($optional('Descrizione'))
                ->rows(2)
                ->maxLength(500),
            Section::make('Impostazioni')
                ->schema([
                    Toggle::make('is_active')
                        ->label('Attivo')
                        ->helperText('Il tipo consenso è selezionabile')
                        ->inline()
                        ->default(true),
                    Toggle::make('is_required')
                        ->label('Obbligatorio')
                        ->helperText('Il paziente deve fornire questo consenso')
                        ->inline()
                        ->default(false),
                ])
                ->extraAttributes(['class' => 'gest-consent-box gest-consent-toggles']),
            Section::make('Altro')
                ->schema([
                    Textarea::make('details')
                        ->label($optional('Spiegazione dettagliata'))
                        ->rows(4)
                        ->maxLength(5000),
                    TextInput::make('sort_order')
                        ->label($optional('Ordine Visualizzazione'))
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->dehydrateStateUsing(fn (mixed $state) => (int) $state),
                ])
                ->collapsible()
                ->collapsed()
                ->extraAttributes(['class' => 'gest-consent-box']),
        ];
    }
}
