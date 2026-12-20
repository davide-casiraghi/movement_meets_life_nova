<?php

namespace App\Filament\Resources\Exercises;

use App\Filament\Resources\Exercises\Pages\ExerciseEditor;
use App\Filament\Resources\Exercises\Pages\ExerciseTemplateEditor;
use App\Models\Exercise;
use Filament\Resources\Resource;

/** Editor pages of the Esercizi; the list is on the Esercizi page. */
class ExerciseResource extends Resource
{
    protected static ?string $model = Exercise::class;

    protected static ?string $slug = 'esercizi/schede';

    protected static ?string $modelLabel = 'esercizio';

    protected static ?string $pluralModelLabel = 'esercizi';

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return [
            'create' => ExerciseEditor::route('/nuovo'),
            'template' => ExerciseTemplateEditor::route('/template-di-default'),
            'edit' => ExerciseEditor::route('/{record}/modifica'),
        ];
    }
}
