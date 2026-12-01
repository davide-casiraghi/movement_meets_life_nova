<?php

namespace App\Filament\Resources\FormTemplates\Pages;

use App\Filament\Pages\Modulistica;
use App\Filament\Resources\FormTemplates\FormTemplateResource;
use App\Models\FormTemplate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

/**
 * "Nuovo modulo" / editing of a template: name, toolbar and an A4 page.
 * The editor (resources/views/filament/pages/form-template-editor.blade.php) is
 * a contenteditable driven by Alpine; the HTML is sanitized when saved.
 */
class FormTemplateEditor extends Page
{
    protected static string $resource = FormTemplateResource::class;

    protected string $view = 'filament.pages.form-template-editor';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?int $recordId = null;

    public string $name = '';

    public string $content = '';

    /** The model edited here: subclasses (the evaluation sheets) swap it. */
    protected static string $model = FormTemplate::class;

    /** @return array{new: string, name: string, saved: string, missing: string, back: string, length: string} */
    public function labels(): array
    {
        return [
            'new' => 'Nuovo modulo',
            'name' => 'Nome del modulo',
            'saved' => 'Modulo salvato',
            'missing' => 'Dai un nome al modulo',
            'back' => 'Torna alla modulistica',
            'length' => 'Il nome può avere al massimo 255 caratteri.',
        ];
    }

    /** @return array<int, string> validation rules of the name */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    protected function backUrl(): string
    {
        return Modulistica::getUrl();
    }

    public function mount(int|string|null $record = null): void
    {
        if ($record === null) {
            abort_unless(auth()->user()->can('create', static::$model), 403);

            return;
        }

        $template = static::$model::findOrFail($record);
        abort_unless(auth()->user()->can('update', $template), 403);

        $this->recordId = $template->id;
        $this->name = $template->name;
        $this->content = (string) $template->content;
    }

    public function getTitle(): string
    {
        return $this->recordId ? $this->name : $this->labels()['new'];
    }

    public function getHeader(): ?View
    {
        return view('filament.gestionale.form-editor-header', ['backUrl' => $this->backUrl(), 'backLabel' => $this->labels()['back']]);
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** Called by the editor with its HTML; true when saved. */
    public function save(string $html): bool
    {
        $this->name = trim($this->name);

        $labels = $this->labels();

        if ($this->name === '') {
            $this->addError('name', $labels['missing'].'.');
            Notification::make()->title($labels['missing'])->danger()->send();

            return false;
        }

        $this->validate(['name' => $this->nameRules()], [
            'name.max' => $labels['length'],
            'name.min' => $labels['length'],
            'name.between' => $labels['length'],
        ]);

        $template = $this->recordId ? static::$model::findOrFail($this->recordId) : new (static::$model);
        abort_unless(auth()->user()->can($template->exists ? 'update' : 'create', $template->exists ? $template : static::$model), 403);

        $template->fill(['name' => $this->name, 'content' => $html])->save();
        $this->content = (string) $template->content;

        Notification::make()->title($labels['saved'])->success()->send();

        if (! $this->recordId) {
            $this->redirect(static::getResource()::getUrl('edit', ['record' => $template]));
        }

        return true;
    }

    /** Whether the toolbar has the fields of the evaluation sheets (SI/NO). */
    public function evaluationTools(): bool
    {
        return false;
    }

    /** @return array<string, array<string, string>> */
    public function placeholders(): array
    {
        // Overridden to [] where there is nothing to fill in.
        return config('gestionale.form_placeholders');
    }
}
