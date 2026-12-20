<?php

namespace App\Filament\Resources\Exercises\Pages;

use App\Filament\Pages\Esercizi;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\Exercise;
use App\Models\StudioSetting;
use App\Support\Gestionale\Studio;
use App\Support\TemplateHtml;
use Filament\Notifications\Notification;

/**
 * "Edit default template" (Esercizi): the text every "Nuova patologia" starts from. Kept in
 * the settings of the practice (key exercise_template); until changed, DEFAULT_SECTIONS.
 */
class ExerciseTemplateEditor extends FormTemplateEditor
{
    protected static string $resource = ExerciseResource::class;

    protected static string $model = Exercise::class;

    public const SETTING = 'exercise_template';

    public const DEFAULT_SECTIONS = [
        'Descrizione',
        'Segni',
        'Sintomi tipici',
        'Test',
        'Educazione del paziente',
        'Esercizi per fasi',
        'Accorgimenti',
    ];

    /** The template of a new pathology: the saved one, else a title for each section. */
    public static function template(): string
    {
        $saved = (string) Studio::get(self::SETTING);

        return trim($saved) !== ''
            ? $saved
            : collect(self::DEFAULT_SECTIONS)->map(fn (string $title) => '<h2>'.e($title).'</h2><p><br></p>')->implode('');
    }

    public function mount(int|string|null $record = null): void
    {
        abort_unless(auth()->user()->can('create', Exercise::class), 403);

        $this->name = 'Template di default';
        $this->content = self::template();
        $this->savedAt = Studio::get(self::SETTING.'_saved_at') ?: null;
    }

    public function getTitle(): string
    {
        return 'Template di default';
    }

    public function labels(): array
    {
        return [
            'new' => 'Template di default',
            'name' => 'Template di default',
            'saved' => 'Template salvato',
            'missing' => '',
            'back' => 'Torna agli esercizi',
            'length' => '',
            'saved_at' => 'Salvato',
        ];
    }

    public function showsName(): bool
    {
        return false;
    }

    protected function backUrl(): string
    {
        return Esercizi::getUrl();
    }

    public function evaluationTools(): bool
    {
        return true;
    }

    public function tabsTool(): bool
    {
        return true;
    }

    public function placeholders(): array
    {
        return [];
    }

    public function autosaveSeconds(): ?int
    {
        return 15;
    }

    public function save(string $html, bool $auto = false): bool
    {
        abort_unless(auth()->user()->can('create', Exercise::class), 403);

        $setting = StudioSetting::query()->first() ?? new StudioSetting;
        $this->savedAt = now()->toIso8601String();
        $setting->data = [...$setting->data ?? [], self::SETTING => TemplateHtml::sanitize($html, images: true), self::SETTING.'_saved_at' => $this->savedAt];
        $setting->updated_by = auth()->id();
        $setting->save();

        $this->content = self::template();

        if (! $auto) {
            Notification::make()->title('Template salvato')->success()->send();
        }

        return true;
    }
}
