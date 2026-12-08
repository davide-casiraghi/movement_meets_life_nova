<?php

namespace App\Filament\Concerns;

use App\Models\Patient;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Services\Gestionale\FormDocuments;
use App\Services\Gestionale\RemoteSigning;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * "Genera modulistica" and "Invia da firmare" of forms of the Modulistica (mounted with
 * ['forms' => [keys]]): the same modals in Modulistica and in the patient page, where the
 * patient is already chosen (defaultFormsPatientId()).
 */
trait HasFormDocumentActions
{
    /** The patient chosen when the modals open (null: to choose). */
    abstract protected function defaultFormsPatientId(): ?int;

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
                    ->default(fn () => Patient::whereKey($this->defaultFormsPatientId())->value('id'))
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('signer', filled($state) ? 'patient' : null))
                    ->required(fn (Get $get) => ! $get('blank')),
                Section::make('Firmatari')
                    ->schema([
                        Select::make('signer')
                            ->label('Chi firma')
                            ->options(fn (Get $get) => ($patient = Patient::find($get('patient_id'))) ? FormDocuments::signerOptions($patient) : [])
                            ->default(fn () => Patient::whereKey($this->defaultFormsPatientId())->exists() ? 'patient' : null)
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
                                'url' => route('filament.gestionale.forms.preview', array_filter([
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

                $forms = array_values(array_filter($arguments['forms'] ?? [], fn ($key) => is_string($key) && array_key_exists($key, FormDocuments::readyForms())));
                abort_if($forms === [], 404);

                // The PDF opens in another tab, in the pdf.js viewer (GeneratedFormsController).
                $url = route('filament.gestionale.forms.generated', array_filter([
                    'forms' => $forms,
                    'patient' => $patient?->getKey(),
                    'signer' => $patient ? ($data['signer'] ?? null) : null,
                    'blank' => $blank ? 1 : null,
                ]));

                $this->js('window.open('.json_encode($url).', "_blank", "noopener")');

                Notification::make()
                    ->title('PDF generato')
                    ->body('Si apre in un\'altra scheda. Se non si è aperta, usa il pulsante.')
                    ->success()
                    ->actions([Action::make('openPdf')->label('Apri il PDF')->button()->url($url, shouldOpenInNewTab: true)])
                    ->send();
            });
    }

    /**
     * "Firma": the forms (one or the selected ones) go to the patient chosen, by email or WhatsApp,
     * with a personal link to read and sign them ("Firma a distanza", see RemoteSigning).
     */
    public function signFormsAction(): Action
    {
        return Action::make('signForms')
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
                    ->default(fn () => Patient::whereKey($this->defaultFormsPatientId())->value('id'))
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('signer', filled($state) ? 'patient' : null))
                    ->required(),
                Select::make('signer')
                    ->label('Chi firma')
                    ->options(fn (Get $get) => ($patient = Patient::find($get('patient_id'))) ? FormDocuments::signerOptions($patient) : [])
                    ->default(fn () => Patient::whereKey($this->defaultFormsPatientId())->exists() ? 'patient' : null)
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

                if ($this instanceof HasTable) {
                    $this->deselectAllTableRecords();
                }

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
}
