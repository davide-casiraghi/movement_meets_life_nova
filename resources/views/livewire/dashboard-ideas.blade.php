{{-- "Idee da sviluppare" (dashboard of the website backend): App\Http\Livewire\DashboardIdeas. --}}
<div>
    <div class="flex items-center justify-between mb-4">
        <h2>Idee da sviluppare</h2>
        <button type="button" wire:click="create" class="inline-flex items-center px-3 py-1.5 bg-primary-600 hover:bg-primary-700 border border-transparent rounded-md text-sm font-medium text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            <svg class="w-4 h-4 mr-1.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
            Nuova idea
        </button>
    </div>

    <ul class="bg-white shadow rounded-lg divide-y divide-gray-100">
        @forelse ($this->ideas() as $idea)
            <li class="flex items-start gap-3 px-6 py-3" wire:key="idea-{{ $idea->id }}">
                <button type="button" wire:click="show({{ $idea->id }})" class="flex-1 min-w-0 text-left group">
                    <span class="block font-medium text-gray-900 group-hover:text-primary-700">{{ $idea->title }}</span>
                </button>

                {{-- ⋮ menu: Modifica, Cancella. --}}
                <div class="relative shrink-0" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" x-on:click="open = ! open" class="p-1 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100" title="Opzioni" aria-label="Opzioni">
                        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM11.5 15.5a1.5 1.5 0 1 0-3 0 1.5 1.5 0 0 0 3 0Z" /></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 z-20 mt-1 w-36 rounded-md bg-white shadow-lg ring-1 ring-black/5 py-1">
                        <button type="button" x-on:click="open = false; $wire.edit({{ $idea->id }})" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Modifica</button>
                        <button type="button" x-on:click="open = false; $wire.confirmDelete({{ $idea->id }})" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">Cancella</button>
                    </div>
                </div>
            </li>
        @empty
            <li class="px-6 py-4 text-gray-500">Nessuna idea per ora.</li>
        @endforelse
    </ul>

    {{-- New idea / changes. Not x-dialog-modal: its focus trap would block the menus and windows of the editor
         (TinyMCE puts them at the end of the page). The text goes to Livewire only when saved. --}}
    <div x-data="{
            show: @entangle('showForm'),
            editor: null,
            pending: '',
            async setContent(html) {
                this.pending = html ?? '';
                if (! this.editor) {
                    const { mountIdeaEditor } = await window.loadIdeaEditor();
                    this.editor = await mountIdeaEditor(this.$refs.body);
                }
                this.editor.setContent(this.pending);
                this.editor.undoManager.clear();
            },
            async save() {
                await $wire.set('body', this.editor ? this.editor.getContent() : '', false);
                await $wire.save();
            },
        }"
        x-on:idea-form-opened.window="setContent($event.detail.body)"
        x-on:keydown.escape.window="if (show && ! document.querySelector('.tox-dialog, .tox-menu')) show = false"
        x-show="show" x-cloak
        class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0">
        <div class="fixed inset-0 bg-gray-500 opacity-75" x-on:click="show = false"></div>
        <div class="relative mb-6 bg-white rounded-lg shadow-xl sm:w-full sm:max-w-4xl sm:mx-auto" role="dialog" aria-modal="true" aria-labelledby="idea-form-title">
            <div class="px-6 py-4">
                <div id="idea-form-title" class="text-lg font-medium text-gray-900">{{ $ideaId ? 'Modifica idea' : 'Nuova idea' }}</div>
                <form id="idea-form" x-on:submit.prevent="save()" class="mt-4 space-y-4 text-sm text-gray-600">
                    <div>
                        <label for="idea-title" class="block text-sm font-medium text-gray-700">Titolo</label>
                        <input id="idea-title" type="text" wire:model="title" maxlength="200" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="idea-body" class="block text-sm font-medium text-gray-700">Testo</label>
                        <div class="mt-1" wire:ignore>
                            <textarea id="idea-body" x-ref="body"></textarea>
                        </div>
                        @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </form>
            </div>
            <div class="flex flex-row justify-end px-6 py-4 bg-gray-100 rounded-b-lg">
                <x-secondary-button x-on:click="show = false">Annulla</x-secondary-button>
                <button type="submit" form="idea-form" class="ml-3 inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-700 border border-transparent rounded-md text-sm font-medium text-white shadow-sm">Salva</button>
            </div>
        </div>
    </div>

    {{-- An idea, to read. --}}
    <x-dialog-modal wire:model="showIdea" maxWidth="2xl">
        @php($current = $showIdea ? $this->current() : null)
        <x-slot name="title">{{ $current?->title }}</x-slot>
        <x-slot name="content">
            @if (filled($current?->body))
                {{-- Cleaned when saved (App\Support\TemplateHtml). --}}
                <div class="prose prose-sm max-w-none text-gray-800">{!! $current->bodyHtml() !!}</div>
            @else
                <p class="text-gray-500">Nessun testo.</p>
            @endif
        </x-slot>
        <x-slot name="footer">
            <x-secondary-button wire:click="$set('showIdea', false)">Chiudi</x-secondary-button>
            @if ($current)
                <button type="button" wire:click="edit({{ $current->id }})" class="ml-3 inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-700 border border-transparent rounded-md text-sm font-medium text-white shadow-sm">Modifica</button>
            @endif
        </x-slot>
    </x-dialog-modal>

    {{-- Delete. --}}
    <x-confirmation-modal wire:model="confirmingDelete" maxWidth="md">
        <x-slot name="title">Cancellare l'idea?</x-slot>
        <x-slot name="content">
            «{{ $confirmingDelete ? $this->current()?->title : '' }}» verrà cancellata definitivamente.
        </x-slot>
        <x-slot name="footer">
            <x-secondary-button wire:click="$set('confirmingDelete', false)">Annulla</x-secondary-button>
            <x-danger-button class="ml-3" wire:click="delete">Cancella</x-danger-button>
        </x-slot>
    </x-confirmation-modal>
</div>
