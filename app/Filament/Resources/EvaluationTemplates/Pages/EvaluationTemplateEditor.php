<?php

namespace App\Filament\Resources\EvaluationTemplates\Pages;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\EvaluationTemplate;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * "Nuova scheda" / editing of an evaluation sheet, with the editor of the Modulistica.
 * A new sheet goes to "Le mie schede", or to the Scale di valutazione with ?libreria=1.
 */
class EvaluationTemplateEditor extends FormTemplateEditor
{
    protected static string $resource = EvaluationTemplateResource::class;

    protected static string $model = EvaluationTemplate::class;

    /** The sheet is (or, when new, will be) of the Scale di valutazione. */
    #[Locked]
    public bool $library = false;

    public function mount(int|string|null $record = null): void
    {
        parent::mount($record);

        $this->library = $record === null
            ? request()->boolean('libreria')
            : (bool) EvaluationTemplate::find($this->recordId)?->library;
    }

    protected function fillTemplate(Model $template, string $html): void
    {
        parent::fillTemplate($template, $html);

        if (! $template->exists) {
            $template->library = $this->library;
        }
    }

    public function labels(): array
    {
        return [
            'new' => $this->library ? 'Nuova scala di valutazione' : 'Nuova scheda',
            'name' => 'Es. Scala di Oswestry',
            'saved' => 'Scheda salvata',
            'missing' => 'Dai un nome alla scheda',
            'back' => 'Torna alle schede di valutazione',
            'length' => 'Il nome deve avere tra 2 e 150 caratteri',
            'saved_at' => 'Salvata',
        ];
    }

    protected function nameRules(): array
    {
        return ['required', 'string', 'between:2,150'];
    }

    protected function backUrl(): string
    {
        return SchedeDiValutazione::getUrl($this->library ? ['tab' => 'library'] : []);
    }

    public function evaluationTools(): bool
    {
        return true;
    }

    public function placeholders(): array
    {
        return [];
    }
}
