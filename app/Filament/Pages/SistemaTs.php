<?php

namespace App\Filament\Pages;

use App\Enums\TsExpenseType;
use App\Enums\VatCode;
use App\Models\TsSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Sistema Tessera Sanitaria. For now: the settings (credentials and sending defaults).
 * Sending the expenses to the TS is still to be built.
 *
 * The saved password and pincode are never sent back to the browser: the fields
 * start empty and, if left empty, the saved values are kept.
 */
class SistemaTs extends Page
{
    protected static ?string $slug = 'sistema-ts';

    protected static ?string $title = 'Sistema TS';

    protected static ?string $navigationLabel = 'Sistema TS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.sistema-ts';

    public const FAQ_URL = 'https://sistemats1.sanita.finanze.it/portale/spese-sanitarie-faq';

    public static function canAccess(): bool
    {
        return auth()->user()?->isPhysiotherapist() ?? false;
    }

    public function getSetting(): ?TsSetting
    {
        return TsSetting::query()->where('user_id', auth()->id())->first();
    }

    protected function getHeaderActions(): array
    {
        return [$this->settingsAction()];
    }

    public function settingsAction(): Action
    {
        return Action::make('settings')
            ->label('Impostazioni')
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->modalHeading('Impostazioni Sistema TS')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Salva')
            ->modalCancelActionLabel('Chiudi')
            ->modalFooterActionsAlignment('end')
            ->extraModalWindowAttributes(['class' => 'gest-ts-modal'])
            ->fillForm(function (): array {
                $setting = $this->getSetting();

                return [
                    'username' => $setting?->username,
                    'owner_code' => $setting?->owner_code,
                    'expense_type' => $setting?->expense_type?->value ?? TsExpenseType::HealthServices->value,
                    'stamp_vat_nature' => $setting?->stamp_vat_nature?->value ?? VatCode::N2_2->value,
                    'show_advanced' => filled($setting?->owner_code),
                ];
            })
            ->schema(fn () => $this->settingsSchema(filled($this->getSetting())))
            ->action(function (array $data): void {
                $setting = $this->getSetting() ?? new TsSetting(['user_id' => auth()->id()]);

                $setting->fill([
                    'username' => strtoupper(trim($data['username'])),
                    'owner_code' => filled($data['owner_code'] ?? null) ? strtoupper(trim($data['owner_code'])) : null,
                    'expense_type' => $data['expense_type'],
                    'stamp_vat_nature' => $data['stamp_vat_nature'],
                ]);

                // Empty secret field = keep the saved one.
                foreach (['password', 'pincode'] as $secret) {
                    if (filled($data[$secret] ?? null)) {
                        $setting->{$secret} = $data[$secret];
                    }
                }

                $setting->save();

                Notification::make()->title('Impostazioni Sistema TS salvate')->success()->send();
            });
    }

    private function settingsSchema(bool $saved): array
    {
        $secret = fn (string $name, string $label, string $placeholder) => TextInput::make($name)
            ->label($label)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->placeholder($saved ? '•••••••• (salvato: lascia vuoto per non cambiarlo)' : $placeholder)
            ->required(! $saved)
            ->maxLength(100);

        return [
            Section::make('Credenziali')
                ->description('Inserire le credenziali relative al sistema tessera sanitaria.')
                ->extraAttributes(['class' => 'gest-ts-section'])
                ->schema([
                    TextInput::make('username')
                        ->label('Codice fiscale (o username)')
                        ->placeholder('Inserisci il CF TS')
                        ->required()
                        ->maxLength(50),
                    $secret('password', 'Password', 'Inserisci la password TS'),
                    $secret('pincode', 'Pincode', 'Inserisci il pincode TS'),
                    TextInput::make('owner_code')
                        ->label(new HtmlString('Codice Proprietario <span class="gest-optional">(opzionale)</span>'))
                        ->placeholder('XXX-YYY-ZZZZZZ')
                        ->regex('/^[A-Za-z0-9]{3}-[A-Za-z0-9]{3}-[A-Za-z0-9]{6}$/')
                        ->validationMessages(['regex' => 'Formato atteso: XXX-YYY-ZZZZZZ'])
                        ->visible(fn (Get $get) => (bool) $get('show_advanced')),
                    Hidden::make('show_advanced')->dehydrated(false),
                    Actions::make([
                        Action::make('toggleAdvanced')
                            ->label(fn (Get $get) => $get('show_advanced') ? 'Nascondi avanzate' : 'Mostra avanzate')
                            ->link()
                            ->size('sm')
                            ->action(fn (Get $get, Set $set) => $set('show_advanced', ! $get('show_advanced'))),
                    ])->key('advanced-toggle')->alignCenter(),
                ]),
            Section::make("Informazioni relative all'invio")
                ->description('Valori predefiniti usati durante l\'invio al Sistema TS. La natura IVA delle prestazioni è quella di ogni fattura.')
                ->extraAttributes(['class' => 'gest-ts-section'])
                ->schema([
                    Select::make('expense_type')
                        ->label('Tipo spesa')
                        ->options(TsExpenseType::class)
                        ->native()
                        ->selectablePlaceholder(false)
                        ->required(),
                    Select::make('stamp_vat_nature')
                        ->label('Natura IVA marca da bollo')
                        ->options(VatCode::natureOptions())
                        ->native()
                        ->selectablePlaceholder(false)
                        ->required(),
                    Text::make(new HtmlString(
                        "NOTA: A partire dal 2021 i soggetti tenuti alla comunicazione delle spese sanitarie al sistema TS, devono trasmettere il dato dell'imposta di bollo, pagata dall'assistito insieme all'intera prestazione, in una riga distinta rispetto al valore della prestazione. "
                        .'<a href="'.self::FAQ_URL.'" target="_blank" rel="noopener noreferrer" class="gest-link">Dettagli</a>'
                    ))->extraAttributes(['class' => 'gest-ts-note']),
                ]),
        ];
    }
}
