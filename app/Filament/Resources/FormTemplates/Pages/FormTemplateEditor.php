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

    public function mount(int|string|null $record = null): void
    {
        if ($record === null) {
            abort_unless(auth()->user()->can('create', FormTemplate::class), 403);

            return;
        }

        $template = FormTemplate::findOrFail($record);
        abort_unless(auth()->user()->can('update', $template), 403);

        $this->recordId = $template->id;
        $this->name = $template->name;
        $this->content = (string) $template->content;
    }

    public function getTitle(): string
    {
        return $this->recordId ? $this->name : 'Nuovo modulo';
    }

    public function getHeader(): ?View
    {
        return view('filament.gestionale.form-editor-header', ['backUrl' => Modulistica::getUrl()]);
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** Called by the editor with its HTML; true when saved. */
    public function save(string $html): bool
    {
        $this->name = trim($this->name);

        if ($this->name === '') {
            $this->addError('name', 'Dai un nome al modulo.');
            Notification::make()->title('Dai un nome al modulo')->danger()->send();

            return false;
        }

        $this->validate(['name' => ['required', 'string', 'max:255']], ['name.max' => 'Il nome può avere al massimo 255 caratteri.']);

        $template = $this->recordId ? FormTemplate::findOrFail($this->recordId) : new FormTemplate;
        abort_unless(auth()->user()->can($template->exists ? 'update' : 'create', $template->exists ? $template : FormTemplate::class), 403);

        $template->fill(['name' => $this->name, 'content' => $html])->save();
        $this->content = (string) $template->content;

        Notification::make()->title('Modulo salvato')->success()->send();

        if (! $this->recordId) {
            $this->redirect(FormTemplateResource::getUrl('edit', ['record' => $template]));
        }

        return true;
    }

    /** @return array<string, array<string, string>> */
    public function placeholders(): array
    {
        return config('gestionale.form_placeholders');
    }
}
