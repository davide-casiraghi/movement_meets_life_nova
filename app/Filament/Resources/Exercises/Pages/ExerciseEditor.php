<?php

namespace App\Filament\Resources\Exercises\Pages;

use App\Filament\Pages\Esercizi;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor;
use App\Models\Exercise;
use App\Support\Gestionale\ExerciseAreas;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/** "Nuova patologia" / editing of an exercise sheet: the editor of the Modulistica, with Categoria, Sottocategoria and Ambito. */
class ExerciseEditor extends FormTemplateEditor
{
    protected static string $resource = ExerciseResource::class;

    protected static string $model = Exercise::class;

    public string $category = '';

    public string $subcategory = '';

    public string $area = '';

    /** A new pathology starts from the default template ("Edit default template"). */
    public function mount(int|string|null $record = null): void
    {
        parent::mount($record);

        if ($record === null) {
            $this->content = ExerciseTemplateEditor::template();
        }
    }

    public function labels(): array
    {
        return [
            'new' => 'Nuova patologia',
            'name' => 'Patologia, es. Lombalgia aspecifica',
            'saved' => 'Esercizio salvato',
            'missing' => 'Scrivi la patologia',
            'back' => 'Torna agli esercizi',
            'length' => 'La patologia deve avere tra 2 e 150 caratteri',
            'saved_at' => 'Salvato',
        ];
    }

    protected function nameRules(): array
    {
        return ['required', 'string', 'between:2,150'];
    }

    protected function backUrl(): string
    {
        return Esercizi::getUrl();
    }

    public function evaluationTools(): bool
    {
        return true;
    }

    public function templateTool(): bool
    {
        return true;
    }

    /** "Insert template": the default template, as saved now. */
    public function defaultTemplate(): string
    {
        abort_unless(auth()->user()->can('create', Exercise::class), 403);

        return ExerciseTemplateEditor::template();
    }

    public function tabsTool(): bool
    {
        return true;
    }

    public function placeholders(): array
    {
        return [];
    }

    public function extraFieldsView(): ?string
    {
        return 'filament.gestionale.exercise-editor-fields';
    }

    /** Choosing a level empties the ones below. */
    public function updatedCategory(): void
    {
        $this->subcategory = '';
        $this->area = '';
    }

    public function updatedSubcategory(): void
    {
        $this->area = '';
    }

    protected function fillExtra($template): void
    {
        $this->category = (string) $template->category;
        $this->subcategory = (string) $template->subcategory;
        $this->area = (string) $template->area;
    }

    /** The changes are saved by themselves every 15 seconds. */
    public function autosaveSeconds(): ?int
    {
        return 15;
    }

    protected function extraProblem(): ?string
    {
        return match (true) {
            $this->category === '' => 'Scegli la categoria',
            $this->subcategory === '' => 'Scegli la sottocategoria',
            ! ExerciseAreas::isValid($this->category, $this->subcategory, $this->area ?: null) => 'Scegli categoria, sottocategoria e ambito dagli elenchi',
            default => null,
        };
    }

    protected function validateExtra(): void
    {
        if ($message = $this->extraProblem()) {
            Notification::make()->title($message)->danger()->send();

            throw ValidationException::withMessages(['classification' => $message.'.']);
        }
    }

    protected function extraAttributes(): array
    {
        return ['category' => $this->category, 'subcategory' => $this->subcategory, 'area' => $this->area ?: null];
    }
}
