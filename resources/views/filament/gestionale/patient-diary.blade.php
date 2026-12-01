{{-- "Diario trattamenti" tab of the patient page (Concerns\ManagesTreatmentDiary). --}}
@php($notes = $this->treatmentNotes())
@php($timezone = config('gestionale.timezone'))
@php($editing = $this->editingNote)

<div class="gest-dy" x-data="{ dialog: null, note: null, number: null, side: 'diario' }" x-on:keydown.escape.window="dialog = null">
    <section class="gest-dy-card">
        <header class="gest-dy-head">
            <h2>Diario trattamenti</h2>
            @can('create', \App\Models\TreatmentNote::class)
                <button type="button" class="gest-dy-new" wire:click="newNote" @disabled($editing === 'new')>
                    <x-filament::icon icon="heroicon-m-plus" class="gest-icon" /> Nuovo
                </button>
            @endcan
        </header>

        @if ($editing === 'new')
            @include('filament.gestionale.patient-diary-editor', ['note' => null])
        @endif

        @if ($notes->isEmpty() && $editing !== 'new')
            <div class="gest-dy-empty">
                <strong>Nessun trattamento</strong>
                <p>Aggiungi il primo trattamento del paziente.</p>
                @can('create', \App\Models\TreatmentNote::class)
                    <x-filament::button wire:click="newNote" icon="heroicon-m-plus" size="sm">Nuovo trattamento</x-filament::button>
                @endcan
            </div>
        @elseif ($notes->isNotEmpty())
            <ol class="gest-dy-timeline">
                @foreach ($notes as $note)
                    <li class="gest-dy-item" wire:key="note-{{ $note->id }}">
                        @if ($editing === (string) $note->id)
                            @include('filament.gestionale.patient-diary-editor', ['note' => $note])
                        @else
                            <article class="gest-dy-note">
                                <header class="gest-dy-note-head">
                                    <div>
                                        <h3><span class="gest-dy-number">#{{ $note->number }}</span> {{ $note->treated_on->locale('it')->translatedFormat('j M Y') }}</h3>
                                        <p class="gest-dy-meta">
                                            <span class="gest-dy-avatar" aria-hidden="true">{{ $this::initials($note->author) }}</span>
                                            {{ $note->created_by === auth()->id() ? 'Creato da te' : 'Creato da '.($note->author?->getFilamentName() ?? 'utente eliminato') }}
                                            <span aria-hidden="true">·</span>
                                            <x-filament::icon icon="heroicon-o-clock" class="gest-icon-xs" />
                                            Modificato il {{ $note->updated_at->setTimezone($timezone)->format('d/m/y, H:i') }}
                                        </p>
                                    </div>
                                    <div class="gest-dy-actions" x-data="{ open: false }" x-on:click.outside="open = false">
                                        @can('update', $note)
                                            <button type="button" class="gest-dy-btn" wire:click="editNote({{ $note->id }})">
                                                <x-filament::icon icon="heroicon-s-pencil" class="gest-icon-xs" /> Modifica
                                            </button>
                                        @endcan
                                        <button type="button" class="gest-dy-btn gest-dy-btn-icon" x-on:click="open = ! open" aria-label="Altre azioni" x-bind:aria-expanded="open">
                                            <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                                        </button>
                                        <div class="gest-dy-menu" x-show="open" x-cloak x-transition.opacity>
                                            <button type="button" x-on:click="open = false; note = {{ $note->id }}; number = {{ $note->number }}; dialog = 'fse'">
                                                <x-filament::icon icon="heroicon-o-clock" class="gest-icon" /> Storico invii FSE
                                            </button>
                                            <button type="button" x-on:click="open = false; side = 'diario'; dialog = 'share'">
                                                <x-filament::icon icon="heroicon-o-share" class="gest-icon" /> Condividi
                                            </button>
                                            @can('delete', $note)
                                                <button type="button" x-on:click="open = false; note = {{ $note->id }}; number = {{ $note->number }}; dialog = 'delete'">
                                                    <x-filament::icon icon="heroicon-s-trash" class="gest-icon" /> Elimina
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                </header>
                                <div class="gest-dy-body">{!! \App\Support\TemplateHtml::sanitize($note->body) !!}</div>
                            </article>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{-- "Elimina" --}}
    <div class="gest-pa-dialog-backdrop" x-show="dialog === 'delete'" x-cloak>
        <div class="gest-dy-confirm" role="alertdialog" aria-modal="true" aria-labelledby="gest-dy-confirm-title" x-on:click.outside="dialog = null">
            <h2 id="gest-dy-confirm-title">Vuoi eliminare il trattamento n° <span x-text="number"></span>?</h2>
            <p>L'eliminazione del trattamento è un'operazione irreversibile.</p>
            <div class="gest-dy-confirm-buttons">
                <button type="button" class="gest-dy-confirm-cancel" x-on:click="dialog = null">Annulla</button>
                <button type="button" class="gest-dy-confirm-ok" x-on:click="dialog = null; $wire.deleteNote(note)">Sì, elimina</button>
            </div>
        </div>
    </div>

    {{-- "Storico invii FSE" --}}
    <div class="gest-pa-dialog-backdrop" x-show="dialog === 'fse'" x-cloak>
        <div class="gest-dy-modal" role="dialog" aria-modal="true" aria-labelledby="gest-dy-fse-title" x-on:click.outside="dialog = null">
            <header class="gest-dy-modal-dark">
                <div>
                    <small>Storico invii FSE</small>
                    <h2 id="gest-dy-fse-title">Trattamento #<span x-text="number"></span></h2>
                </div>
                <button type="button" x-on:click="dialog = null" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
            </header>
            <p class="gest-dy-modal-empty">Nessun invio FSE per questo trattamento.</p>
            <footer class="gest-dy-modal-foot">
                <button type="button" x-on:click="dialog = null">Chiudi</button>
            </footer>
        </div>
    </div>

    {{-- "Condividi" (Collaborazione clinica) --}}
    <div class="gest-pa-dialog-backdrop" x-show="dialog === 'share'" x-cloak>
        <div class="gest-dy-share" role="dialog" aria-modal="true" aria-labelledby="gest-dy-share-title" x-on:click.outside="dialog = null">
            <header class="gest-dy-share-head">
                <div>
                    <small>Collaborazione clinica</small>
                    <h2 id="gest-dy-share-title">{{ $this->getRecord()->full_name }} <span>{{ $this->getRecord()->birth_date?->format('d-m-Y') }}</span></h2>
                    <p>Gestisci chi può leggere o modificare i tuoi record clinici di questo paziente.</p>
                </div>
                <button type="button" x-on:click="dialog = null" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
            </header>
            <div class="gest-dy-share-body">
                <nav>
                    @foreach (['paziente' => ['Paziente', 'heroicon-s-users'], 'valutazioni' => ['Valutazioni', 'heroicon-s-clipboard-document-list'], 'diario' => ['Diario', 'heroicon-s-book-open']] as $key => [$label, $icon])
                        <button type="button" x-on:click="side = '{{ $key }}'" x-bind:class="side === '{{ $key }}' && 'gest-dy-share-on'">
                            <x-filament::icon :icon="$icon" class="gest-icon" /> {{ $label }}
                        </button>
                    @endforeach
                </nav>
                <div class="gest-dy-share-empty">
                    <span><x-filament::icon icon="heroicon-s-user-minus" class="gest-icon" /></span>
                    <p>{{ $this->otherCollaborators() === 0 ? 'Non ci sono altri collaboratori attivi nello studio con cui condividere.' : 'La condivisione con i collaboratori sarà disponibile a breve.' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
