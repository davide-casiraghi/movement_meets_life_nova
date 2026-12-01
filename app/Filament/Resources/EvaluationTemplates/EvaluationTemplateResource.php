<?php

namespace App\Filament\Resources\EvaluationTemplates;

use App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor;
use App\Models\EvaluationTemplate;
use Filament\Resources\Resource;

/** Editor pages of "Le mie schede"; the list is on the Schede di valutazione page. */
class EvaluationTemplateResource extends Resource
{
    protected static ?string $model = EvaluationTemplate::class;

    protected static ?string $slug = 'schede-di-valutazione/schede';

    protected static ?string $modelLabel = 'scheda';

    protected static ?string $pluralModelLabel = 'schede';

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return [
            'create' => EvaluationTemplateEditor::route('/nuova'),
            'edit' => EvaluationTemplateEditor::route('/{record}/modifica'),
        ];
    }
}
