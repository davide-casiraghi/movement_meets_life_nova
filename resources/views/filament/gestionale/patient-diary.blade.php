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
                                            <button type="button" class="gest-dy-btn" x-on:click="note = {{ $note->id }}; number = {{ $note->number }}; dialog = 'reasoning'">
                                                <x-filament::icon icon="heroicon-o-light-bulb" class="gest-icon-xs" /> Ragionamento clinico
                                            </button>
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
                                            <button type="button" x-on:click="open = false; note = {{ $note->id }}; number = {{ $note->number }}; dialog = 'send'">
                                                <x-filament::icon icon="heroicon-o-paper-airplane" class="gest-icon" /> Invia al paziente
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
                                @if ($note->hasReasoning())
                                    {{-- "Ragionamento clinico": only the texts written. --}}
                                    <section class="gest-dy-reasoning" aria-label="Ragionamento clinico">
                                        <h4><x-filament::icon icon="heroicon-o-light-bulb" class="gest-icon-xs" /> Ragionamento clinico</h4>
                                        <dl>
                                            @foreach (\App\Models\TreatmentNote::REASONING as $field => [$label])
                                                @if (filled($note->{$field}))
                                                    <dt>{{ $label }}</dt>
                                                    @if ($field === \App\Models\TreatmentNote::REASONING_EDITOR)
                                                        <dd class="gest-dy-body">{!! \App\Support\TemplateHtml::sanitize($note->{$field}) !!}</dd>
                                                    @else
                                                        <dd>{{ $note->{$field} }}</dd>
                                                    @endif
                                                @endif
                                            @endforeach
                                        </dl>
                                    </section>
                                @endif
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

    {{-- "Ragionamento clinico": three texts of the treatment, to plan the next session. --}}
    <div class="gest-pa-dialog-backdrop" x-show="dialog === 'reasoning'" x-cloak>
        <div class="gest-dy-confirm gest-dy-send gest-dy-reasoning-dialog" role="dialog" aria-modal="true" aria-labelledby="gest-dy-reasoning-title" x-on:click.outside="if (! saving) dialog = null"
             x-data="{
                texts: {}, loading: false, saving: false,
                init() { $watch('dialog', async (value) => {
                    if (value !== 'reasoning') { return; }
                    this.texts = {};
                    this.loading = true;
                    this.texts = await $wire.clinicalReasoning(note);
                    Alpine.$data(this.$refs.next.firstElementChild).load(this.texts.reasoning_next);
                    this.loading = false;
                    this.$nextTick(() => this.$refs.first.focus());
                }); },
                async save() {
                    if (this.saving || this.loading) { return; }
                    this.saving = true;
                    const saved = await $wire.saveClinicalReasoning(note, { ...this.texts, reasoning_next: Alpine.$data(this.$refs.next.firstElementChild).html() });
                    this.saving = false;
                    if (saved) { dialog = null; }
                },
             }">
            <h2 id="gest-dy-reasoning-title">Ragionamento clinico · trattamento n° <span x-text="number"></span></h2>
            <p class="gest-dy-send-loading" x-show="loading" x-cloak><x-filament::loading-indicator class="gest-icon-sm" /> Carico…</p>
            <div class="gest-dy-send-message" x-show="! loading">
                @foreach (\App\Models\TreatmentNote::REASONING as $field => [$label, $hint])
                    @if ($field === \App\Models\TreatmentNote::REASONING_EDITOR)
                        {{-- "Prossima seduta": the editor of the diary, with its buttons. --}}
                        <div class="gest-dy-send-field">
                            <span id="gest-dy-reasoning-next">{{ $label }}</span>
                            <small>{{ $hint }}</small>
                            <div x-ref="next"><div class="gest-dy-reasoning-editor" x-data="gestNoteEditor(null, null, '', false)" x-on:click.outside="menu = null">
                                <div class="gest-dy-frame">
                                    @include('filament.gestionale.patient-diary-toolbar')
                                    <div x-ref="area" wire:ignore class="gest-dy-area gest-dy-body" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="gest-dy-reasoning-next" spellcheck="true" x-on:input="changed()"></div>
                                </div>
                            </div></div>
                        </div>
                    @else
                        <label class="gest-dy-send-field">{{ $label }}
                            <small>{{ $hint }}</small>
                            <textarea rows="3" x-model="texts.{{ $field }}" maxlength="{{ \App\Models\TreatmentNote::REASONING_MAX }}" @if ($loop->first) x-ref="first" @endif></textarea>
                        </label>
                    @endif
                @endforeach
            </div>
            <div class="gest-dy-confirm-buttons">
                <button type="button" class="gest-dy-confirm-cancel" x-on:click="dialog = null" x-bind:disabled="saving">Annulla</button>
                <button type="button" class="gest-dy-send-btn" x-on:click="save()" x-bind:disabled="saving || loading">
                    <x-filament::loading-indicator class="gest-icon-sm" x-show="saving" x-cloak />
                    <span x-text="saving ? 'Salvataggio…' : 'Salva'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- "Invia al paziente": by email (PDF attached) or WhatsApp (the text in the chat). --}}
    @php($patient = $this->getRecord())
    <div class="gest-pa-dialog-backdrop" x-show="dialog === 'send'" x-cloak>
        <div class="gest-dy-confirm gest-dy-send" role="dialog" aria-modal="true" aria-labelledby="gest-dy-send-title" x-on:click.outside="if (! sending && ! loading) dialog = null"
             x-data="{
                channel: null, message: '', subject: '', loading: false, sending: false,
                max: { email: {{ \App\Services\Gestionale\TreatmentNoteSender::EMAIL_MAX }}, whatsapp: {{ \App\Services\Gestionale\TreatmentNoteSender::WHATSAPP_MAX }} },
                init() { $watch('dialog', (value) => { if (value === 'send') { this.channel = null; } }); },
                async choose(channel) {
                    if (this.loading) { return; }
                    this.loading = true;
                    const proposed = await $wire.noteMessage(note);
                    this.loading = false;
                    this.message = proposed.message;
                    this.subject = proposed.subject;
                    this.channel = channel;
                    this.$nextTick(() => this.$refs.message.focus());
                },
                get ready() { return this.message.trim() !== '' && this.message.length <= this.max[this.channel] && (this.channel !== 'email' || this.subject.trim() !== ''); },
                async send() {
                    if (this.sending || ! this.ready) { return; }
                    this.sending = true;
                    // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
                    const tab = this.channel === 'whatsapp' ? window.open('', '_blank') : null;
                    const url = await $wire.sendNote(note, this.channel, this.message, this.channel === 'email' ? this.subject : null);
                    this.sending = false;
                    if (tab) { url ? (tab.location.href = url) : tab.close(); }
                    if (url !== null) { dialog = null; }
                },
             }">
            <h2 id="gest-dy-send-title" x-text="channel ? 'Anteprima del messaggio' : 'Invia il trattamento n° ' + number + ' al paziente'"></h2>

            {{-- Step 1: the channel. --}}
            <template x-if="! channel">
                <div>
                    <p>Come vuoi inviarlo a {{ $patient->first_name }}?</p>
                    <div class="gest-dy-send-options">
                        <button type="button" x-on:click="choose('email')" x-bind:disabled="loading" @disabled(blank($patient->email))>
                            <x-filament::icon icon="heroicon-o-envelope" class="gest-icon" />
                            <span><strong>Email</strong><small>{{ filled($patient->email) ? 'A '.$patient->email : 'Il paziente non ha un indirizzo email' }}</small></span>
                        </button>
                        <button type="button" x-on:click="choose('whatsapp')" x-bind:disabled="loading" @disabled($patient->whatsappNumber() === null)>
                            <img src="{{ asset('images/gestionale/whatsapp.png') }}" alt="" width="20" height="20">
                            <span><strong>WhatsApp</strong><small>{{ $patient->whatsappNumber() !== null ? 'Al '.$patient->mobile : 'Il paziente non ha un cellulare valido' }}</small></span>
                        </button>
                    </div>
                    <p class="gest-dy-send-loading" x-show="loading" x-cloak><x-filament::loading-indicator class="gest-icon-sm" /> Preparo il messaggio…</p>
                </div>
            </template>

            {{-- Step 2: the message, editable. --}}
            <div class="gest-dy-send-message" x-show="channel" x-cloak>
                <p x-text="channel === 'email' ? {{ \Illuminate\Support\Js::from('Per email a '.$patient->email) }} : {{ \Illuminate\Support\Js::from('Su WhatsApp al '.$patient->mobile.': il messaggio lo invii tu dalla chat.') }}"></p>
                <template x-if="channel === 'email'">
                    <label class="gest-dy-send-field">Oggetto
                        <input type="text" x-model="subject" maxlength="{{ \App\Services\Gestionale\TreatmentNoteSender::SUBJECT_MAX }}">
                    </label>
                </template>
                <label class="gest-dy-send-field">Messaggio
                    <textarea x-ref="message" rows="12" x-model="message"></textarea>
                </label>
                <small class="gest-dy-send-count" x-bind:class="channel && message.length > max[channel] && 'gest-dy-send-over'" x-text="channel ? message.length + ' / ' + max[channel] : ''"></small>
            </div>

            <div class="gest-dy-confirm-buttons">
                <button type="button" class="gest-dy-confirm-cancel" x-show="! channel" x-on:click="dialog = null" x-bind:disabled="loading">Annulla</button>
                <button type="button" class="gest-dy-confirm-cancel" x-show="channel" x-cloak x-on:click="channel = null" x-bind:disabled="sending">Indietro</button>
                <button type="button" class="gest-dy-send-btn" x-show="channel" x-cloak x-bind:class="channel === 'whatsapp' && 'gest-dy-send-btn-whatsapp'" x-on:click="send()" x-bind:disabled="sending || ! ready">
                    <x-filament::loading-indicator class="gest-icon-sm" x-show="sending" x-cloak />
                    <span x-text="sending ? 'Invio in corso…' : (channel === 'email' ? 'Invia' : 'Apri WhatsApp e invia')"></span>
                </button>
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
