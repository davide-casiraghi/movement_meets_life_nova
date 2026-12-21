<?php

namespace App\Http\Livewire;

use App\Models\Idea;
use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/**
 * "Idee da sviluppare" on the dashboard of the website backend: "Nuova idea" opens a window
 * with title and text; each idea opens to be read, and its menu (⋮) has Modifica and Cancella.
 */
class DashboardIdeas extends Component
{
    /** The roles of the backend routes (routes/web.php): Livewire updates do not go through them. */
    public const ROLES = ['Super Admin', 'Admin', 'Post editor', 'Event editor'];

    public bool $showForm = false;

    public bool $showIdea = false;

    public bool $confirmingDelete = false;

    public ?int $ideaId = null;

    public string $title = '';

    public string $body = '';

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    public function create(): void
    {
        $this->authorizeAccess();
        $this->resetErrorBag();
        $this->reset('ideaId', 'title', 'body', 'showIdea');
        $this->openForm();
    }

    public function show(int $id): void
    {
        $this->authorizeAccess();
        $this->ideaId = Idea::findOrFail($id)->id;
        $this->showIdea = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeAccess();
        $idea = Idea::findOrFail($id);
        $this->resetErrorBag();
        $this->ideaId = $idea->id;
        $this->title = $idea->title;
        $this->body = $idea->bodyHtml();
        $this->showIdea = false;
        $this->openForm();
    }

    /** The editor (TinyMCE, outside Livewire) gets the text of the idea when the window opens. */
    private function openForm(): void
    {
        $this->showForm = true;
        $this->dispatch('idea-form-opened', body: $this->body);
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $data = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:200000'],
        ], [
            'title.required' => 'Scrivi il titolo.',
            'title.max' => 'Il titolo può avere al massimo 200 caratteri.',
            'body.max' => 'Il testo è troppo lungo.',
        ]);
        $data['title'] = trim($data['title']);
        // HTML of the editor: only text formatting, lists, tables and links are kept.
        $body = TemplateHtml::sanitize($data['body']);
        $data['body'] = trim(strip_tags($body)) === '' && ! str_contains($body, '<table') ? null : $body;

        $this->ideaId
            ? Idea::findOrFail($this->ideaId)->update($data)
            : Idea::create([...$data, 'user_id' => auth()->id()]);

        $this->reset('ideaId', 'title', 'body', 'showForm');
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeAccess();
        $this->ideaId = Idea::findOrFail($id)->id;
        $this->showIdea = false;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        $this->authorizeAccess();
        Idea::whereKey($this->ideaId)->delete();
        $this->reset('ideaId', 'confirmingDelete');
    }

    public function current(): ?Idea
    {
        return $this->ideaId ? Idea::find($this->ideaId) : null;
    }

    /** @return Collection<int, Idea> */
    public function ideas(): Collection
    {
        return Idea::query()->latest()->latest('id')->get();
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(self::ROLES), 403);
    }

    public function render()
    {
        return view('livewire.dashboard-ideas');
    }
}
