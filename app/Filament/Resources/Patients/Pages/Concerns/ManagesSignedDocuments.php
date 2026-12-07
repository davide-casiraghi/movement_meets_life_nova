<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Services\Gestionale\DocumentSigning;
use App\Services\Gestionale\FormDocuments;
use App\Services\Gestionale\RemoteSigning;
use Filament\Actions\Action as NotificationAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use InvalidArgumentException;
use Throwable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Scheda paziente > Consensi > "Firma elettronica": forms of the Modulistica signed in the
 * practice on the screen (simple electronic signature, see DocumentSigning), and the list of
 * the signed documents.
 */
trait ManagesSignedDocuments
{
    /** @return Collection<int, SignedDocument> */
    public function signedDocuments(): Collection
    {
        return auth()->user()->can('viewAny', SignedDocument::class)
            ? $this->getRecord()->signedDocuments()->with(['author', 'signatureRequest'])->get()
            : collect();
    }

    /** @return Collection<int, SignatureRequest> "Firma a distanza" links still waiting to be signed */
    public function pendingSignatureRequests(): Collection
    {
        return auth()->user()->can('viewAny', SignedDocument::class)
            ? $this->getRecord()->signatureRequests()->with('sender')->get()->filter->isPending()->values()
            : collect();
    }

    /** "Invia da firmare": the documents go by email (or WhatsApp) with a personal link to sign them. */
    public function sendForSignatureAction(): Action
    {
        return Action::make('sendForSignature')
            ->modalHeading(new HtmlString('<span class="gest-modal-eyebrow">Firma a distanza</span>Invia documenti da firmare'))
            ->modalDescription('Chi firma riceve un link personale, valido '.SignatureRequest::DAYS.' giorni: inserisce la data di nascita del paziente, legge i documenti, sceglie i consensi e firma dal telefono o dal computer. Poi riceve una copia per email.')
            ->modalWidth(Width::TwoExtraLarge)
            ->authorize(fn () => auth()->user()->can('create', SignedDocument::class) && auth()->user()->can('view', $this->getRecord()))
            ->schema(fn () => [
                CheckboxList::make('forms')
                    ->label('Documenti da firmare')
                    ->options(FormDocuments::readyForms())
                    ->required()
                    ->validationMessages(['required' => 'Scegli almeno un documento.']),
                Select::make('signer')
                    ->label('Chi firma')
                    ->options(FormDocuments::signerOptions($this->getRecord()))
                    ->default('patient')
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                Radio::make('channel')
                    ->label('Invia con')
                    ->options(SignatureRequest::CHANNELS)
                    ->descriptions(fn (Get $get) => collect(SignatureRequest::CHANNELS)
                        ->map(fn (string $label, string $channel) => RemoteSigning::recipient($this->getRecord(), (string) $get('signer'), $channel)
                            ?? ($channel === 'email' ? 'Manca l\'indirizzo email' : 'Manca il cellulare'))
                        ->all())
                    ->default('email')
                    ->required(),
            ])
            ->modalSubmitActionLabel('Invia')
            ->modalCancelActionLabel('Annulla')
            ->action(function (array $data, Action $action): void {
                try {
                    $url = RemoteSigning::send($this->getRecord(), (array) ($data['forms'] ?? []), (string) $data['signer'], (string) $data['channel']);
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

                if ($url === null) {
                    Notification::make()->title('Documenti inviati per email')
                        ->body('Il link è stato inviato a '.RemoteSigning::recipient($this->getRecord(), (string) $data['signer'], 'email').' e vale '.SignatureRequest::DAYS.' giorni.')
                        ->success()->send();

                    return;
                }

                Notification::make()->title('Messaggio WhatsApp pronto')
                    ->body('Apri WhatsApp e invia il messaggio. Il link vale '.SignatureRequest::DAYS.' giorni.')
                    ->success()
                    ->persistent()
                    ->actions([NotificationAction::make('openWhatsapp')->label('Apri WhatsApp')->button()->url($url, shouldOpenInNewTab: true)])
                    ->send();
            });
    }

    /** "Annulla" of a link waiting to be signed: it stops working. */
    public function cancelSignatureRequest(int $id): void
    {
        abort_unless(auth()->user()->can('create', SignedDocument::class), 403);
        $request = $this->getRecord()->signatureRequests()->findOrFail($id);

        if ($request->isPending()) {
            $request->forceFill(['cancelled_at' => now()])->save();
            AccessLog::record('signature_request_cancelled', $this->getRecord(), ['forms' => array_column($request->forms, 'name')]);
        }

        Notification::make()->title('Richiesta di firma annullata')->success()->send();
    }

    /** "Invia copia": the signed PDF by email (to who signed, or another address). */
    public function sendSignedCopyAction(): Action
    {
        return Action::make('sendSignedCopy')
            ->modalHeading('Invia copia del documento firmato')
            ->modalDescription(fn (array $arguments) => $this->findSignedDocument($arguments['document'] ?? null)->title())
            ->modalWidth(Width::Large)
            ->schema(fn (array $arguments) => [
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->default(RemoteSigning::signerEmail($this->findSignedDocument($arguments['document'] ?? null))),
            ])
            ->modalSubmitActionLabel('Invia')
            ->action(function (array $data, array $arguments): void {
                $document = $this->findSignedDocument($arguments['document'] ?? null);

                try {
                    RemoteSigning::sendCopy($document, $data['email']);
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->title('Invio non riuscito')->body('Riprova tra poco.')->danger()->send();

                    return;
                }

                Notification::make()->title('Copia inviata a '.$data['email'])->success()->send();
            });
    }

    private function findSignedDocument(mixed $id): SignedDocument
    {
        $document = $this->getRecord()->signedDocuments()->findOrFail((int) $id);
        abort_unless(auth()->user()->can('view', $document), 403);

        return $document;
    }

    public function signDocumentAction(): Action
    {
        return Action::make('signDocument')
            ->modalHeading(new HtmlString('<span class="gest-modal-eyebrow">Firma elettronica</span>Firma documenti'))
            ->modalDescription(fn () => 'Documenti per '.FormDocuments::patientLabel($this->getRecord()).'.')
            ->modalWidth(Width::FourExtraLarge)
            ->extraModalWindowAttributes(['class' => 'gest-sign-modal'])
            ->authorize(fn () => auth()->user()->can('create', SignedDocument::class) && auth()->user()->can('view', $this->getRecord()))
            ->steps(fn () => [
                Step::make('Documenti')
                    ->schema([
                        CheckboxList::make('forms')
                            ->label('Documenti da firmare')
                            ->options(FormDocuments::readyForms())
                            ->required()
                            ->validationMessages(['required' => 'Scegli almeno un documento.'])
                            ->live(),
                        Select::make('signer')
                            ->label('Chi firma')
                            ->options(FormDocuments::signerOptions($this->getRecord()))
                            ->default('patient')
                            ->selectablePlaceholder(false)
                            ->required()
                            ->live(),
                    ]),
                Step::make('Lettura e consensi')
                    ->description('Da far leggere a chi firma')
                    ->schema([
                        View::make('filament.gestionale.sign-documents-text')
                            ->viewData(fn (Get $get) => ['documents' => $this->documentsToSign($get('forms'), $get('signer'))]),
                        ...ConsentType::query()->where('is_active', true)->ordered()->get()
                            ->map(fn (ConsentType $type) => Radio::make("consent_{$type->id}")
                                ->label($type->name.($type->is_required ? ' (obbligatorio)' : ''))
                                ->helperText($type->description)
                                ->options(['granted' => 'Acconsento', 'denied' => 'Non acconsento'])
                                ->inline()
                                ->required()
                                ->validationMessages(['required' => 'Scegli se acconsenti o no.']))
                            ->all(),
                    ]),
                Step::make('Firma')
                    ->schema([
                        ViewField::make('signature')
                            ->label(fn (Get $get) => 'Firma di '.$this->signerName($get('signer')))
                            ->view('filament.gestionale.signature-pad')
                            ->required()
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (DocumentSigning::signaturePng($value) === null) {
                                    $fail('Firma nel riquadro.');
                                }
                            })
                            ->validationMessages(['required' => 'Firma nel riquadro.']),
                        Toggle::make('send_copy')
                            ->label(fn (Get $get) => 'Invia una copia per email a '.RemoteSigning::recipient($this->getRecord(), (string) $get('signer'), 'email'))
                            ->default(true)
                            ->visible(fn (Get $get) => RemoteSigning::recipient($this->getRecord(), (string) $get('signer'), 'email') !== null),
                    ]),
            ])
            ->modalSubmitActionLabel('Firma')
            ->modalCancelActionLabel('Annulla')
            ->action(function (array $data): void {
                $patient = $this->getRecord();
                $forms = array_values(array_intersect((array) ($data['forms'] ?? []), array_keys(FormDocuments::readyForms())));
                $consents = ConsentType::query()->where('is_active', true)->pluck('id')
                    ->mapWithKeys(fn (int $id) => [$id => ($data["consent_{$id}"] ?? null) === 'granted'])
                    ->all();

                $document = DocumentSigning::sign($patient, $forms, (string) $data['signer'], $consents, (string) $data['signature']);

                $copy = null;
                if (($data['send_copy'] ?? false) && ($email = RemoteSigning::signerEmail($document))) {
                    try {
                        RemoteSigning::sendCopy($document, $email);
                        $copy = "Copia inviata a {$email}.";
                    } catch (Throwable $exception) {
                        report($exception);
                        $copy = 'La copia per email non è stata inviata: riprova con «Invia copia».';
                    }
                }

                Notification::make()
                    ->title('Documento firmato')
                    ->body(trim($document->title().' '.$copy))
                    ->success()
                    ->send();
            });
    }

    /** The "i" next to "Firma elettronica": the signature used now (FES) and the one that can be added (FEA). */
    public function signatureInfoAction(): Action
    {
        return Action::make('signatureInfo')
            ->modalHeading('Informazioni sulla firma elettronica')
            ->modalContent(view('filament.gestionale.signature-info'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Chiudi');
    }

    public function downloadSignedDocument(int $id): StreamedResponse
    {
        $document = $this->getRecord()->signedDocuments()->findOrFail($id);
        abort_unless(auth()->user()->can('view', $document), 403);
        $document->logView();

        $name = count($document->forms) === 1 ? $document->forms[0]['name'] : 'Documenti firmati';
        $filename = Str::slug($name.' '.$this->getRecord()->full_name.' '.$document->signed_at->copy()->setTimezone(config('gestionale.timezone'))->format('Y-m-d')).'.pdf';

        return response()->streamDownload(fn () => print ($document->pdf()), $filename, ['Content-Type' => 'application/pdf']);
    }

    public static function signedOn(Carbon $date): string
    {
        return $date->copy()->setTimezone(config('gestionale.timezone'))->format('d/m/Y H:i');
    }

    /** @return array<int, array{name: string, html: string}> */
    private function documentsToSign(mixed $forms, mixed $signer): array
    {
        $keys = array_values(array_intersect((array) $forms, array_keys(FormDocuments::readyForms())));
        if ($keys === []) {
            return [];
        }

        $patient = $this->getRecord();
        $representative = FormDocuments::representative($patient, is_string($signer) ? $signer : null);

        return FormDocuments::filled($keys, $patient, $representative);
    }

    private function signerName(mixed $signer): string
    {
        $patient = $this->getRecord();

        return FormDocuments::signerLabel($patient, FormDocuments::representative($patient, is_string($signer) ? $signer : null));
    }
}
