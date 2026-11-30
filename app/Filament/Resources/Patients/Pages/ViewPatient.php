<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Concerns\LogsRecordView;
use App\Filament\Resources\Patients\PatientResource;
use App\Filament\Resources\TreatmentSessions\TreatmentSessionResource;
use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\PatientConsent;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;

/**
 * The patient page, in tabs. "Generali" is the registry with the sessions,
 * "Consensi" the consents of the "Catalogo Consensi"; the other tabs are
 * still to be built ("Under construction").
 */
class ViewPatient extends ViewRecord
{
    use LogsRecordView;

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

    public function updatedTab(): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'generali';
        }
    }

    public function content(Schema $schema): Schema
    {
        $this->updatedTab();

        return $schema->components([
            View::make('filament.gestionale.patient-tabs'),
            ...match ($this->tab) {
                'generali' => [$this->getInfolistContentComponent(), $this->getRelationManagersContentComponent()],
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

    public function signDocumentAction(): Action
    {
        return Action::make('signDocument')
            ->action(fn () => Notification::make()
                ->title('Firma elettronica')
                ->body('Questa funzione sarà disponibile a breve.')
                ->info()
                ->send());
    }

    public function getTitle(): string
    {
        return $this->getRecord()->full_name;
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->trashed() ? 'Paziente archiviato' : null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Indietro')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->color('gray')
                ->url($this->getResource()::getUrl('index')),
            Action::make('newSession')
                ->label('Nuova seduta')
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->url(fn () => TreatmentSessionResource::getUrl('create', ['patient' => $this->getRecord()->getKey()])),
            EditAction::make()->label('Modifica'),
        ];
    }
}
