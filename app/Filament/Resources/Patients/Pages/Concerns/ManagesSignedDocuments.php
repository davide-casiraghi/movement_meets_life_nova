<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\ConsentType;
use App\Models\SignedDocument;
use App\Services\Gestionale\DocumentSigning;
use App\Services\Gestionale\FormDocuments;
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
            ? $this->getRecord()->signedDocuments()->with('author')->get()
            : collect();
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

                Notification::make()
                    ->title('Documento firmato')
                    ->body($document->title())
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
