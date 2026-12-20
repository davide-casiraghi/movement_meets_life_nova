<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Concerns\LogsRecordView;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesAppointmentsTab;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesAttachmentsTab;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesEvaluationsTab;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesLabels;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesSignedDocuments;
use App\Filament\Resources\Patients\Pages\Concerns\ManagesTreatmentDiary;
use App\Filament\Resources\Patients\Pages\Concerns\RequestsPatientData;
use App\Filament\Resources\Patients\Pages\Concerns\SendsStudioDirections;
use App\Filament\Pages\Modulistica;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Support\ProformaActions;
use App\Models\AccessLog;
use App\Services\Gestionale\FormDocuments;
use App\Models\ConsentType;
use App\Models\Invoice;
use App\Models\PatientConsent;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;

/**
 * The patient page, in tabs. The header (status, name, birth date, "Crea Fattura"
 * and the ⋮ menu) is the same in every tab. "Generali" is the registry, "Fatture"
 * the patient's documents, "Consensi" the consents of the "Catalogo Consensi", "Allegati"
 * the patient's files (encrypted); the other tabs are still to be built ("Under construction").
 */
class ViewPatient extends ViewRecord
{
    use LogsRecordView {
        mount as mountAndLogView;
    }
    use ManagesAppointmentsTab;
    use SendsStudioDirections;
    use ManagesAttachmentsTab;
    use ManagesEvaluationsTab;
    use ManagesLabels;
    use ManagesSignedDocuments;
    use \App\Filament\Concerns\HasFormDocumentActions;
    use ManagesTreatmentDiary;
    use RequestsPatientData;

    protected static string $resource = PatientResource::class;

    public const TABS = [
        'generali' => ['Generali', 'heroicon-s-home'],
        'valutazioni' => ['Valutazioni', 'heroicon-o-user-circle'],
        'diario' => ['Diario Trattamenti', 'heroicon-o-bars-3-bottom-left'],
        'allegati' => ['Allegati', 'heroicon-o-paper-clip'],
        'appuntamenti' => ['Appuntamenti', 'heroicon-o-calendar-days'],
        'fatture' => ['Fatture', 'heroicon-o-document-text'],
        'consensi' => ['Consensi', 'heroicon-o-pencil-square'],
    ];

    #[Url]
    public string $tab = 'generali';

    /** Tabs an accountant can open: no evaluations, diary, attachments or appointments. */
    public const ACCOUNTANT_TABS = ['generali', 'fatture', 'consensi'];

    /** @return array<string, array{0: string, 1: string}> */
    public function visibleTabs(): array
    {
        return auth()->user()?->isPhysiotherapist()
            ? self::TABS
            : array_intersect_key(self::TABS, array_flip(self::ACCOUNTANT_TABS));
    }

    public function updatedTab(): void
    {
        if (! array_key_exists($this->tab, $this->visibleTabs())) {
            $this->tab = 'generali';
        }
    }

    public function mount(int|string $record): void
    {
        $this->mountAndLogView($record);

        if ($this->canEditPatient()) {
            $this->fillForm();
        }
    }

    /** "Generali" is the form itself for who can change the patient, read only otherwise. */
    public function canEditPatient(): bool
    {
        return auth()->user()?->can('update', $this->getRecord()) ?? false;
    }

    /** The form of "Generali". */
    public function form(Schema $schema): Schema
    {
        return PatientForm::configure($schema);
    }

    /**
     * The form gets the encrypted fields it shows ($hidden in the model, left out by
     * attributesToArray()), never the clinical ones it does not show.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        return Arr::except([...$data, ...$record->only($record->getHidden())], PatientForm::CLINICAL_FIELDS);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->model($this->getRecord())
            ->operation('edit')
            ->statePath('data');
    }

    /** The form of "Generali" with "Aggiorna dati paziente" and "Elimina paziente" at the bottom. */
    private function patientFormComponent(): Form
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('savePatient')
            ->footer([
                Actions::make([
                    Action::make('backToPatients')
                        ->label('Torna ai pazienti')
                        ->icon(Heroicon::ArrowLeft)
                        ->link()
                        ->color('gray')
                        ->url(PatientResource::getUrl('index')),
                    // Left of "Aggiorna dati paziente": opens patient-data-request.blade.php.
                    Action::make('requestPatientData')
                        ->label('Chiedi dati al paziente')
                        ->icon(Heroicon::OutlinedPaperAirplane)
                        ->color('gray')
                        ->visible(fn () => ! $this->getRecord()->trashed())
                        ->alpineClickHandler("\$dispatch('gest-patient-data-request')")
                        ->extraAttributes(['class' => 'gest-patient-data-btn']),
                    Action::make('savePatient')
                        ->label('Aggiorna dati paziente')
                        ->submit('savePatient')
                        ->keyBindings(['mod+s']),
                ])->alignment(Alignment::Between)->key('patient-form-actions'),
                Actions::make([
                    Action::make('deletePatientLink')
                        ->label('Elimina paziente')
                        ->link()
                        ->color('danger')
                        ->extraAttributes(['class' => 'gest-patient-delete-link'])
                        ->visible(fn () => ! $this->getRecord()->trashed() && auth()->user()->can('delete', $this->getRecord()))
                        ->action(fn () => $this->replaceMountedAction('archivePatient', ['delete' => true])),
                ])->alignment(Alignment::End)->key('patient-delete-actions')->extraAttributes(['class' => 'gest-patient-delete-row']),
            ]);
    }

    /** "Aggiorna dati paziente": the patient and the legal representatives. */
    public function savePatient(): void
    {
        $record = $this->getRecord();
        abort_unless($this->canEditPatient(), 403);

        DB::transaction(function () use ($record): void {
            $record->update($this->form->getState());
        });

        $this->fillForm();
        Notification::make()->title('Dati paziente aggiornati')->success()->send();
    }

    public function content(Schema $schema): Schema
    {
        $this->updatedTab();

        return $schema->components([
            View::make('filament.gestionale.patient-tabs'),
            ...match ($this->tab) {
                'generali' => $this->canEditPatient()
                    ? [$this->patientFormComponent(), View::make('filament.gestionale.patient-data-request')]
                    : [$this->getInfolistContentComponent()],
                'valutazioni' => [View::make('filament.gestionale.patient-evaluations')],
                'diario' => [View::make('filament.gestionale.patient-diary')],
                'allegati' => [View::make('filament.gestionale.patient-attachments')],
                'appuntamenti' => [View::make('filament.gestionale.patient-appointments')],
                'fatture' => [View::make('filament.gestionale.patient-invoices')],
                'consensi' => [View::make('filament.gestionale.patient-consents')],
                default => [View::make('filament.gestionale.under-construction')],
            },
        ]);
    }

    /**
     * The active types of the catalogue, each with the patient's consent.
     *
     * @return Collection<int, array{type: ConsentType, consent: ?PatientConsent}>
     */
    public function consentCards(): Collection
    {
        $consents = $this->getRecord()->consents()->get()->keyBy('consent_type_id');

        return ConsentType::query()->where('is_active', true)->ordered()->get()
            ->map(fn (ConsentType $type) => ['type' => $type, 'consent' => $consents->get($type->id)]);
    }

    /** @return Collection<int, string> names of the required consents not given */
    public function missingRequiredConsents(): Collection
    {
        return $this->consentCards()
            ->filter(fn (array $card) => $card['type']->is_required && ! $card['consent']?->isGranted())
            ->map(fn (array $card) => $card['type']->name)
            ->values();
    }

    public function grantConsentAction(): Action
    {
        return Action::make('grantConsent')
            ->action(function (array $arguments): void {
                $type = ConsentType::where('is_active', true)->findOrFail($arguments['type'] ?? null);
                $patient = $this->getRecord();

                PatientConsent::updateOrCreate(
                    ['patient_id' => $patient->getKey(), 'consent_type_id' => $type->id],
                    ['granted_at' => now(), 'revoked_at' => null],
                );
                AccessLog::record('consent_granted', $patient, ['consent' => $type->name]);

                Notification::make()->title("{$type->name}: consenso concesso")->success()->send();
            });
    }

    public function revokeConsentAction(): Action
    {
        return Action::make('revokeConsent')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Revocare il consenso "'.ConsentType::find($arguments['type'] ?? null)?->name.'"?')
            ->modalDescription('Il consenso risulterà revocato da oggi. Potrai concederlo di nuovo in qualsiasi momento.')
            ->modalSubmitActionLabel('Revoca')
            ->color('danger')
            ->action(function (array $arguments): void {
                $patient = $this->getRecord();
                $consent = $patient->consents()->where('consent_type_id', $arguments['type'] ?? null)->firstOrFail();
                $consent->update(['revoked_at' => now()]);
                AccessLog::record('consent_revoked', $patient, ['consent' => $consent->type->name]);

                Notification::make()->title("{$consent->type->name}: consenso revocato")->success()->send();
            });
    }

    public function consentDetailsAction(): Action
    {
        return Action::make('consentDetails')
            ->modalHeading(fn (array $arguments) => ConsentType::find($arguments['type'] ?? null)?->name)
            ->modalDescription(fn (array $arguments) => ConsentType::find($arguments['type'] ?? null)?->description)
            ->modalContent(fn (array $arguments) => new HtmlString(
                '<div class="gest-consent-details">'.nl2br(e(ConsentType::find($arguments['type'] ?? null)?->details ?: 'Nessuna spiegazione dettagliata.')).'</div>'
            ))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Chiudi')
            ->modalWidth(Width::Large);
    }

    /** The patient's invoices and proformas, newest first ("Fatture" tab). */
    public function patientInvoices(): Collection
    {
        abort_unless(auth()->user()->can('viewAny', Invoice::class), 403);

        return Invoice::query()
            ->where('patient_id', $this->getRecord()->getKey())
            ->orderByDesc('issued_on')->orderByDesc('year')->orderByDesc('number')
            ->get();
    }

    public function proformaPdfUrl(Invoice $proforma): string
    {
        return ProformaActions::pdfUrl($proforma);
    }

    /**
     * Data an invoice (and the Sistema TS) needs that the patient does not have yet:
     * shown as a warning next to the name and on "Crea Fattura".
     *
     * @return list<string>
     */
    public function missingInvoiceData(): array
    {
        $patient = $this->getRecord();

        return array_keys(array_filter([
            'codice fiscale' => blank($patient->fiscal_code) && blank($patient->vat_number),
            'indirizzo' => blank($patient->address),
            'CAP' => blank($patient->postal_code),
            'comune' => blank($patient->city),
        ]));
    }

    public function getTitle(): string
    {
        return $this->getRecord()->full_name;
    }

    /** "Paziente", the status and the labels above the name; the name with its warning. */
    public function getHeading(): Htmlable
    {
        return new HtmlString(view('filament.gestionale.patient-heading', [
            'patient' => $this->getRecord(),
            'missing' => $this->missingInvoiceData(),
            'missingConsents' => $this->missingRequiredConsents()->isNotEmpty(),
            ...$this->labelsForHeading(),
        ])->render());
    }

    /** Under the name: the date of birth and the age ("10-04-1979 - 47 anni"). */
    /** Under the name: date of birth with the age ("10-04-1979 - 47 anni"), mobile and email. */
    public function getSubheading(): ?Htmlable
    {
        $patient = $this->getRecord();
        $age = $patient->birth_date ? (int) $patient->birth_date->diffInYears(today()) : null;
        $parts = array_filter([
            $patient->birth_date ? ['heroicon-s-cake', $patient->birth_date->format('d-m-Y').' - '.$age.' '.($age === 1 ? 'anno' : 'anni')] : null,
            filled($patient->mobile) ? ['heroicon-s-phone', $patient->mobile] : null,
            filled($patient->email) ? ['heroicon-s-envelope', $patient->email] : null,
        ]);

        return $parts ? new HtmlString(implode('', array_map(
            fn (array $part) => '<span class="gest-patient-birth">'.svg($part[0], 'gest-icon')->toHtml().e($part[1]).'</span>',
            $parts,
        ))) : null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** "In carico" / "Archiviato" of the header: archiving keeps everything and can be undone. */
    public function archivePatientAction(): Action
    {
        return Action::make('archivePatient')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => ($arguments['delete'] ?? false) ? 'Eliminare il paziente?' : 'Archiviare il paziente?')
            ->modalDescription('Non comparirà più tra i pazienti attivi: lo trovi in «Pazienti › Archiviati». La scheda, le fatture e i consensi restano conservati e puoi ripristinarlo quando vuoi.')
            ->modalSubmitActionLabel(fn (array $arguments) => ($arguments['delete'] ?? false) ? 'Elimina' : 'Archivia')
            ->color('danger')
            ->authorize(fn () => auth()->user()->can('delete', $this->getRecord()))
            ->action(function (): void {
                $this->getRecord()->delete();
                Notification::make()->title('Paziente archiviato')->success()->send();
            });
    }

    public function restorePatientAction(): Action
    {
        return Action::make('restorePatient')
            ->requiresConfirmation()
            ->modalHeading('Rimettere il paziente in carico?')
            ->modalSubmitActionLabel('Rimetti in carico')
            ->authorize(fn () => auth()->user()->can('restore', $this->getRecord()))
            ->action(function (): void {
                $this->getRecord()->restore();
                Notification::make()->title('Paziente di nuovo in carico')->success()->send();
            });
    }

    /**
     * "Elimina dati paziente" (right to erasure, art. 17 GDPR): the patient and all their data are
     * deleted for good, files included. The invoices stay (they must be kept for 10 years) with the
     * customer data copied when they were issued. The access log keeps only that it happened.
     */
    public function erasePatientDataAction(): Action
    {
        return Action::make('erasePatientData')
            ->label('Elimina dati paziente')
            ->icon(Heroicon::ArchiveBoxXMark)
            ->color('danger')
            ->modalIcon(Heroicon::ExclamationTriangle)
            ->modalHeading('Eliminare per sempre i dati del paziente?')
            ->modalDescription(fn () => new HtmlString(
                'Vengono cancellati <strong>per sempre</strong>: anagrafica, rappresentanti legali, anamnesi, valutazioni e scale, body chart, '
                .'diario trattamenti, allegati, consensi e documenti firmati, appuntamenti, sedute e pacchetti, questionari e messaggi. '
                .'<strong>Non si può annullare.</strong><br><br>'
                .'Restano solo le <strong>fatture e proforma</strong> ('.$this->getRecord()->invoices()->count().'): le fatture vanno conservate 10 anni, con i dati del cliente di quando sono state emesse.<br><br>'
                .'Prima di procedere, se serve, usa <strong>Stampa cartella</strong> per conservarne una copia.'
            ))
            ->schema([
                \Filament\Forms\Components\TextInput::make('confirmation')
                    ->label(fn () => 'Per confermare scrivi il nome del paziente: '.$this->getRecord()->full_name)
                    ->required()
                    ->autocomplete(false)
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                        if (mb_strtolower(trim((string) $value)) !== mb_strtolower(trim($this->getRecord()->full_name))) {
                            $fail('Il nome non corrisponde.');
                        }
                    }),
            ])
            ->modalSubmitActionLabel('Elimina per sempre')
            ->authorize(fn () => auth()->user()->can('forceDelete', $this->getRecord()))
            ->action(function (): void {
                $patient = $this->getRecord();
                $invoices = $patient->invoices()->count();

                DB::transaction(function () use ($patient, $invoices): void {
                    AccessLog::record('patient_erased', $patient, ['invoices_kept' => $invoices]);
                    // Appointments would stay in the calendar without the patient: deleted too.
                    $patient->appointments()->withTrashed()->forceDelete();
                    $patient->forceDelete();
                });

                Notification::make()->title('Dati del paziente eliminati')->body($invoices ? "Restano solo le fatture ({$invoices})." : null)->success()->send();

                $this->redirect(PatientResource::getUrl('index'));
            });
    }

    /** "Genera modulistica" / "Firma" of the patient page: the patient is this one. */
    protected function defaultFormsPatientId(): ?int
    {
        return $this->getRecord()->getKey();
    }

    /**
     * The forms of "Genera o firma un modulo": I tuoi moduli, then the Libreria Standard.
     *
     * @return array<int, array{key: string, name: string, group: string, ready: bool, url: string}>
     */
    public function patientFormsList(): array
    {
        $ready = FormDocuments::readyForms();
        $patient = $this->getRecord()->getKey();
        $row = fn (string $key, string $name, string $group) => [
            'key' => $key,
            'name' => $name,
            'group' => $group,
            'ready' => isset($ready[$key]),
            'url' => route('filament.gestionale.forms.preview', ['form' => $key, 'patient' => $patient, 'signer' => 'patient', 'embed' => 1]),
        ];

        return \App\Models\FormTemplate::query()->orderBy('name')->get()
            ->map(fn (\App\Models\FormTemplate $form) => $row("tpl:{$form->id}", $form->name, 'I tuoi moduli'))
            ->concat(Modulistica::library()->sortBy('name')->map(fn (array $form) => $row("lib:{$form['key']}", $form['name'], 'Libreria Standard'))->values())
            ->values()
            ->all();
    }

    /** The eye of "Genera o firma un modulo": the preview of that form filled with the patient's data. */
    public function previewPatientForm(string $key): void
    {
        abort_unless(array_key_exists($key, FormDocuments::readyForms()), 404);

        $this->replaceMountedAction('patientFormPreview', ['form' => $key]);
    }

    /** Like "Anteprima" of Modulistica: the PDF (pdf.js, as wide as the modal), "Genera PDF" and "Firma". */
    public function patientFormPreviewAction(): Action
    {
        $form = fn (array $arguments) => FormDocuments::find((string) ($arguments['form'] ?? '')) ?? abort(404);

        return Action::make('patientFormPreview')
            ->modalHeading(fn (array $arguments) => new HtmlString(
                '<span class="gest-preview-eyebrow">Modulo <span class="gest-preview-source">'
                .(str_starts_with((string) ($arguments['form'] ?? ''), 'tpl:') ? 'I tuoi moduli' : 'Libreria Standard').'</span></span>'
                .e($form($arguments)['name'])
            ))
            ->modalDescription(fn () => 'Per '.$this->getRecord()->full_name)
            ->modalContent(fn (array $arguments) => view('filament.gestionale.form-preview', [
                'url' => route('filament.gestionale.forms.preview', ['form' => $form($arguments)['key'], 'patient' => $this->getRecord()->getKey(), 'signer' => 'patient', 'embed' => 1]),
            ]))
            ->modalWidth(Width::FiveExtraLarge)
            ->extraModalWindowAttributes(['class' => 'gest-preview-modal gest-preview-modal-patient'])
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->extraModalFooterActions(fn (array $arguments) => [
                Action::make('previewGenerate')
                    ->label('Genera PDF')
                    ->outlined()
                    ->action(fn () => $this->replaceMountedAction('generate', ['forms' => [$form($arguments)['key']]])),
                Action::make('previewSign')
                    ->label('Firma')
                    ->action(fn () => $this->replaceMountedAction('signForms', ['forms' => [$form($arguments)['key']]])),
            ]);
    }

    /** "Genera" / "Firma" of "Genera o firma un modulo": the same modals as in Modulistica, with this patient. */
    public function openPatientForms(string $what, array $keys): void
    {
        $keys = array_values(array_intersect(array_filter($keys, 'is_string'), array_keys(FormDocuments::readyForms())));

        if ($keys === []) {
            Notification::make()->title('Scegli almeno un modulo')->warning()->send();

            return;
        }

        $this->replaceMountedAction($what === 'sign' ? 'signForms' : 'generate', ['forms' => $keys]);
    }

    /** Menu entries not built yet. */
    private function comingSoon(string $name, string $label, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->action(fn () => Notification::make()->title($label)->body('Questa funzione sarà disponibile a breve.')->info()->send());
    }

    protected function getHeaderActions(): array
    {
        $patient = fn () => $this->getRecord()->getKey();
        $missing = $this->missingInvoiceData();

        return [
            Action::make('createInvoice')
                ->label('Crea Fattura')
                ->icon($missing ? Heroicon::ExclamationTriangle : null)
                ->tooltip($missing ? 'Mancano: '.implode(', ', $missing) : null)
                ->extraAttributes(['class' => 'gest-patient-invoice-btn'])
                ->authorize(fn () => auth()->user()->can('create', Invoice::class))
                ->url(fn () => InvoiceResource::getUrl('create', ['patient' => $patient()])),
            ActionGroup::make([
                ActionGroup::make([
                    Action::make('createProforma')
                        ->label('Crea proforma')
                        ->icon(Heroicon::DocumentText)
                        ->authorize(fn () => auth()->user()->can('create', Invoice::class))
                        ->url(fn () => InvoiceResource::getUrl('create-proforma', ['patient' => $patient()])),
                    Action::make('generateForms')
                        ->label('Genera modulistica')
                        ->icon(Heroicon::ClipboardDocumentList)
                        ->authorize(fn () => auth()->user()->can('viewAny', \App\Models\FormTemplate::class))
                        ->modalHeading('Genera o firma un modulo')
                        ->modalDescription(fn () => 'Per '.$this->getRecord()->full_name)
                        ->modalContent(fn () => view('filament.gestionale.patient-forms-picker', ['forms' => $this->patientFormsList()]))
                        ->modalWidth(Width::TwoExtraLarge)
                        ->extraModalWindowAttributes(['class' => 'gest-fp-modal'])
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false),
                    Action::make('printRecord')
                        ->label('Stampa cartella')
                        ->icon(Heroicon::Printer)
                        ->visible(fn () => auth()->user()->can('viewAny', \App\Models\PatientEvaluation::class) && auth()->user()->can('viewAny', \App\Models\TreatmentNote::class))
                        ->url(fn () => route('filament.gestionale.patient-record.print', ['patient' => $patient()]))
                        ->openUrlInNewTab(),
                    $this->comingSoon('collaboration', 'Collaborazione', Heroicon::UserGroup),
                ])->dropdown(false),
                ActionGroup::make([
                    $this->erasePatientDataAction(),
                ])->dropdown(false),
                ActionGroup::make([
                    Action::make('deletePatient')
                        ->label('Elimina paziente')
                        ->icon(Heroicon::Trash)
                        ->visible(fn () => ! $this->getRecord()->trashed())
                        ->action(fn () => $this->replaceMountedAction('archivePatient', ['delete' => true])),
                ])->dropdown(false),
            ])
                ->icon(Heroicon::EllipsisVertical)
                ->button()
                ->hiddenLabel()
                ->label('Altre azioni')
                ->extraAttributes(['class' => 'gest-patient-more-btn']),
            Action::make('back')
                ->label('Indietro')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->color('gray')
                ->extraAttributes(['class' => 'gest-patient-back'])
                ->url($this->getResource()::getUrl('index')),
        ];
    }
}
