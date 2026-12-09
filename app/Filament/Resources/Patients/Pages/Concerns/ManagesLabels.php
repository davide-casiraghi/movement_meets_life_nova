<?php

namespace App\Filament\Resources\Patients\Pages\Concerns;

use App\Models\AccessLog;
use App\Models\Label;
use Filament\Notifications\Notification;

/**
 * "Etichette paziente" in the header of the patient page: add a label by writing it (an
 * existing one of the patients, or a new one), remove it with the ×. Only for who manages the
 * labels (the physiotherapists): given to a patient a label can be health data.
 */
trait ManagesLabels
{
    public function canManageLabels(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Label::class) && auth()->user()->can('update', $this->getRecord());
    }

    /** Adds the label called $name: the existing one of the patients, or a new one. */
    public function addLabel(string $name): void
    {
        abort_unless($this->canManageLabels(), 403);
        $name = Label::clean($name);
        if ($name === '') {
            return;
        }
        if (mb_strlen($name) > 60) {
            Notification::make()->title('Nome troppo lungo: al massimo 60 caratteri')->danger()->send();

            return;
        }

        $patient = $this->getRecord();
        $label = Label::findByName($name, Label::PATIENT);
        if ($label && ! $label->is_active) {
            Notification::make()->title('L’etichetta «'.$label->name.'» è disattivata')->body('Riattivala da «Gestisci etichette».')->warning()->send();

            return;
        }
        if ($label && $patient->labels()->whereKey($label->getKey())->exists()) {
            return;
        }

        $label ??= Label::create(['name' => $name, 'type' => Label::PATIENT]);
        $patient->labels()->attach($label->getKey(), ['created_at' => now()]);
        $label->touch();
        AccessLog::record('label_added', $patient, ['label_id' => $label->getKey()]);
    }

    public function removeLabel(int $labelId): void
    {
        abort_unless($this->canManageLabels(), 403);
        $patient = $this->getRecord();

        if ($patient->labels()->detach($labelId)) {
            AccessLog::record('label_removed', $patient, ['label_id' => $labelId]);
        }
    }

    /** For the header: the labels of the patient and the ones that can still be added. */
    protected function labelsForHeading(): array
    {
        if (! $this->canManageLabels()) {
            return ['labels' => null, 'suggestions' => []];
        }
        $labels = $this->getRecord()->labels()->get()->sortBy(fn (Label $label) => mb_strtolower($label->name))->values();

        return [
            'labels' => $labels,
            'suggestions' => Label::forPatients()->reject(fn (Label $label) => $labels->contains($label))->pluck('name')->all(),
        ];
    }
}
