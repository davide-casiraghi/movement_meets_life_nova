<?php

namespace App\Filament\Resources\EvaluationTemplates\Pages;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\EvaluationTemplate;

/** "Nuova scheda" / editing of an evaluation sheet, with the editor of the Modulistica. */
class EvaluationTemplateEditor extends FormTemplateEditor
{
    protected static string $resource = EvaluationTemplateResource::class;

    protected static string $model = EvaluationTemplate::class;

    public function labels(): array
    {
        return [
            'new' => 'Nuova scheda',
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
        return SchedeDiValutazione::getUrl();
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
