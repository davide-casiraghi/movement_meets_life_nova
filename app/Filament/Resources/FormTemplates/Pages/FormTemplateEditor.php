<?php

namespace App\Filament\Resources\FormTemplates\Pages;

use App\Filament\Pages\Modulistica;
use App\Filament\Resources\FormTemplates\FormTemplateResource;
use App\Http\Controllers\Gestionale\TemplateImageController;
use App\Models\FormTemplate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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

    /** When the template was last saved (ISO 8601), shown next to "Salva". */
    public ?string $savedAt = null;

    /** The image chosen in "Inserisci immagine" > "Carica" (evaluation sheets only). */
    public $imageUpload = null;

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
            'saved_at' => 'Salvato',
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
        $this->fillExtra($template);
        $this->content = (string) $template->content;
        $this->savedAt = $template->updated_at?->toIso8601String();
    }

    /** The name field above the toolbar (not for a single text such as the default template of the Esercizi). */
    public function showsName(): bool
    {
        return true;
    }

    public function getTitle(): string
    {
        return $this->recordId ? $this->name : $this->labels()['new'];
    }

    public function getHeader(): ?View
    {
        return view('filament.gestionale.form-editor-header', [
            'backUrl' => $this->backUrl(),
            'backLabel' => $this->labels()['back'],
            'savedLabel' => $this->savedLabel(),
        ]);
    }

    /** "Salvata alle 14:11" (today) or "Salvata il 28/11/2026 alle 14:11". */
    public function savedLabel(): ?string
    {
        if (! $this->savedAt) {
            return null;
        }

        $at = Carbon::parse($this->savedAt)->setTimezone(config('gestionale.timezone'));
        $day = $at->isSameDay(now(config('gestionale.timezone'))) ? '' : ' il '.$at->format('d/m/Y');

        return $this->labels()['saved_at'].$day.' alle '.$at->format('H:i');
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * Called by the editor with its HTML; true when saved. The automatic save ($auto, see
     * autosaveSeconds()) says nothing: it skips what is not valid yet (saved once fixed) and
     * a new one stays on the page, at the address of its edit page.
     */
    public function save(string $html, bool $auto = false): bool
    {
        $this->name = trim($this->name);

        $labels = $this->labels();

        if ($auto && (Validator::make(['name' => $this->name], ['name' => $this->nameRules()])->fails() || $this->extraProblem() !== null)) {
            return false;
        }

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

        $this->validateExtra();

        $template->fill(['name' => $this->name, 'content' => $html, ...$this->extraAttributes()])->save();
        $this->content = (string) $template->content;
        $this->savedAt = $template->updated_at?->toIso8601String();

        if ($auto) {
            if (! $this->recordId) {
                $this->recordId = $template->getKey();
                $this->js('history.replaceState(history.state, "", '.json_encode(static::getResource()::getUrl('edit', ['record' => $template])).')');
            }

            return true;
        }

        Notification::make()->title($labels['saved'])->success()->send();

        if (! $this->recordId) {
            $this->redirect(static::getResource()::getUrl('edit', ['record' => $template]));
        }

        return true;
    }

    /** Why the extra fields cannot be saved yet, or null (checked quietly by the automatic save). */
    protected function extraProblem(): ?string
    {
        return null;
    }

    /**
     * Stores the uploaded image and returns the address to put in the sheet.
     * Only raster images (no SVG, which could carry scripts), up to 5 MB.
     */
    public function storeImage(): ?string
    {
        abort_unless($this->evaluationTools(), 403);
        abort_unless(auth()->user()->can('create', static::$model), 403);

        $this->validate(
            ['imageUpload' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']],
            [
                'imageUpload.mimes' => "L'immagine deve essere JPG, PNG, GIF o WEBP.",
                'imageUpload.max' => "L'immagine può pesare al massimo 5 MB.",
                'imageUpload.required' => "Scegli un'immagine.",
            ],
        );

        $extension = strtolower($this->imageUpload->guessExtension() ?: $this->imageUpload->getClientOriginalExtension());
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        abort_unless(in_array($extension, ['jpg', 'png', 'gif', 'webp'], true), 422);

        $name = Str::uuid().'.'.$extension;
        $this->imageUpload->storeAs(TemplateImageController::DIRECTORY, $name, TemplateImageController::DISK);
        $this->imageUpload = null;

        // Not saved (e.g. folder not writable): no address of an image that does not exist.
        if (! Storage::disk(TemplateImageController::DISK)->exists(TemplateImageController::DIRECTORY.'/'.$name)) {
            return null;
        }

        return TemplateImageController::url($name);
    }

    /** View with more fields next to the name (the classification of the Esercizi), or null. */
    public function extraFieldsView(): ?string
    {
        return null;
    }

    /** Fills the extra fields from the record being edited. */
    protected function fillExtra($template): void {}

    /** Checks the extra fields before saving (adds errors, throws ValidationException). */
    protected function validateExtra(): void {}

    /** @return array<string, mixed> the extra fields to save */
    protected function extraAttributes(): array
    {
        return [];
    }

    /** Seconds between the automatic saves of the changes (save($html, auto: true)); null: only with "Salva". */
    public function autosaveSeconds(): ?int
    {
        return null;
    }

    /** Whether the toolbar has the fields of the evaluation sheets (SI/NO). */
    public function evaluationTools(): bool
    {
        return false;
    }

    /** The "Tabs" button (a box of text with tabs): only in the exercise sheets. */
    /** "Insert template" in the toolbar (exercise sheets: the default template of the Esercizi). */
    public function templateTool(): bool
    {
        return false;
    }

    public function tabsTool(): bool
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
