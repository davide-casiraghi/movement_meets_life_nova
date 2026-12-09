<?php

namespace App\Filament\Resources\Labels\Pages;

use App\Filament\Pages\Calendario;
use App\Filament\Resources\Labels\LabelResource;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Label;
use App\Models\Patient;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class ManageLabels extends ManageRecords
{
    protected static string $resource = LabelResource::class;

    protected static ?string $title = 'Etichette';

    protected ?string $subheading = 'Crea e organizza le etichette da usare per pazienti e eventi nei calendari.';

    /** The patient whose labels opened this page: "Indietro" goes back there. */
    #[Url(as: 'paziente')]
    public ?int $patient = null;

    /** "calendario" when opened from the filters of the Calendario: "Indietro" goes back there. */
    #[Url(as: 'da')]
    public ?string $from = null;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crea etichetta')
                ->modalHeading('Crea etichetta')
                ->modalDescription('Crea una nuova etichetta centralizzata da usare per pazienti o calendari.')
                ->modalWidth('xl')
                ->fillForm(fn () => ['type' => $this->from === 'calendario' ? Label::CALENDAR : Label::PATIENT])
                ->modalSubmitActionLabel('Crea')
                ->createAnother(false)
                ->successNotificationTitle('Etichetta creata'),
            Action::make('back')
                ->label('Indietro')
                ->icon(Heroicon::ArrowLeft)
                ->link()
                ->color('gray')
                ->url(fn () => $this->from === 'calendario' ? Calendario::getUrl() : ($this->patient && Patient::withTrashed()->whereKey($this->patient)->exists()
                    ? PatientResource::getUrl('view', ['record' => $this->patient])
                    : PatientResource::getUrl('index'))),
        ];
    }
}
