<?php

namespace App\Filament\Resources\FormTemplates;

use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\FormTemplate;
use Filament\Resources\Resource;

/** Editor pages of "I miei moduli"; the list is on the Modulistica page. */
class FormTemplateResource extends Resource
{
    protected static ?string $model = FormTemplate::class;

    protected static ?string $slug = 'modulistica/moduli';

    protected static ?string $modelLabel = 'modulo';

    protected static ?string $pluralModelLabel = 'moduli';

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return [
            'create' => FormTemplateEditor::route('/nuovo'),
            'edit' => FormTemplateEditor::route('/{record}/modifica'),
        ];
    }
}
