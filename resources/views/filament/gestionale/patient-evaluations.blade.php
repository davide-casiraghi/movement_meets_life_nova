{{-- "Valutazioni" tab of the patient page (Concerns\ManagesEvaluationsTab). --}}
@php($evaluations = $this->evaluationItems())
@php($shown = $this->shownEvaluation($evaluations))
@php($shownScale = $shown instanceof \App\Models\Scales\ScaleResult)
@php($default = $shown ? null : $this->defaultSheet())
@php($timezone = config('gestionale.timezone'))
@php($canWrite = auth()->user()->can('create', \App\Models\PatientEvaluation::class))

<div class="gest-ev" x-data="{ chooser: false, questionnaire: false }" x-on:keydown.escape.window="chooser = false; questionnaire = false">
    <section class="gest-ev-main">
        <header class="gest-ev-head">
            <div>
                <h2>{{ $shownScale ? $shown->title() : ($shown?->title ?? 'Prima Valutazione') }}</h2>
                @if ($shown)
                    <p class="gest-ev-meta">
                        <span class="gest-dy-avatar" aria-hidden="true">{{ $this::initials($shown->author) }}</span>
                        Creato il <strong>{{ $shown->created_at->setTimezone($timezone)->format('d/m/Y') }}</strong>
                        <span class="gest-ev-sep" aria-hidden="true"></span>
                        <span class="gest-dy-avatar" aria-hidden="true">{{ $this::initials($shown->editor ?? $shown->author) }}</span>
                        Modificato il <strong>{{ $shown->updated_at->setTimezone($timezone)->format('d/m/Y, H:i') }}</strong>
                    </p>
                @endif
            </div>
            <div class="gest-ev-actions">
                @if ($shown && ! $shownScale)
                    <button type="button" class="gest-ev-btn gest-ev-btn-icon" title="Invia valutazione" aria-label="Invia valutazione" wire:click="sendEvaluation">
                        <x-filament::icon icon="heroicon-s-paper-airplane" class="gest-icon" />
                    </button>
                    <a href="{{ $this->evaluationPrintUrl($shown) }}" target="_blank" rel="noopener" class="gest-ev-btn gest-ev-btn-icon" title="Stampa valutazione" aria-label="Stampa valutazione">
                        <x-filament::icon icon="heroicon-s-printer" class="gest-icon" />
                    </a>
                @endif
                @if ($shown ? auth()->user()->can('update', $shown) : $canWrite)
                    <a href="{{ $shownScale ? $this->scaleEditUrl($shown) : $this->evaluationEditUrl($shown) }}" class="gest-ev-btn" title="Modifica valutazione">
                        <x-filament::icon icon="heroicon-s-pencil" class="gest-icon" /> Modifica
                    </a>
                @endif
            </div>
        </header>
        <div class="gest-ev-body gest-sheet-preview">
            @if ($shownScale)
                @include('filament.gestionale.scales.scale', ['scale' => $shown::scale(), 'mode' => 'show', 'result' => $shown])
            @else
                {!! \App\Support\TemplateHtml::sanitize($shown?->content ?? $default?->content, images: true) !!}
            @endif
        </div>
    </section>

    <aside class="gest-ev-side">
        {{-- Always shown, also before the first evaluation (then without the search). --}}
        <section class="gest-ev-card" x-data="{ search: '' }">
                <header class="gest-ev-card-head">
                    <h3>Valutazioni</h3>
                    @if ($canWrite)
                        <div class="gest-ev-card-tools">
                            <button type="button" class="gest-dy-new" x-on:click="questionnaire = true"><x-filament::icon icon="heroicon-m-paper-airplane" class="gest-icon" /> Invia questionario</button>
                            <button type="button" class="gest-dy-new" x-on:click="chooser = true"><x-filament::icon icon="heroicon-m-plus" class="gest-icon" /> Nuova</button>
                        </div>
                    @endif
                </header>
                @if ($evaluations->isEmpty())
                    <p class="gest-ev-none">Nessuna valutazione ancora.</p>
                @else
                <input type="search" class="gest-ev-search" placeholder="Cerca valutazioni..." x-model="search" aria-label="Cerca valutazioni">
                <ul class="gest-ev-list">
                    @foreach ($evaluations as $evaluation)
                        @php($isScale = $evaluation instanceof \App\Models\Scales\ScaleResult)
                        @php($itemKey = $this::itemKey($evaluation))
                        @php($title = $isScale ? $evaluation->title() : $evaluation->title)
                        <li wire:key="ev-{{ $itemKey }}" x-show="@js(mb_strtolower($title)).includes(search.toLowerCase().trim())" class="gest-ev-item-row" x-data="{ menu: false }">
                            <button type="button" @if ($isScale) wire:click="showScaleResult(@js($itemKey))" @else wire:click="showEvaluation({{ $evaluation->id }})" @endif @class(['gest-ev-item', 'gest-ev-item-scale' => $isScale, 'gest-ev-item-on' => $shown && $this::itemKey($shown) === $itemKey])>
                                <strong>{{ $title }}</strong>
                                <span class="gest-ev-item-meta">
                                    <span class="gest-dy-avatar" aria-hidden="true">{{ $this::initials($evaluation->author) }}</span>
                                    @if ($isScale && $evaluation->filledByPatient())
                                        Compilata dal paziente
                                    @else
                                        {{ $evaluation->created_by === auth()->id() ? 'Creata da te' : 'Creata da '.($evaluation->author?->getFilamentName() ?? 'utente eliminato') }}
                                    @endif
                                    <x-filament::icon icon="heroicon-o-clock" class="gest-icon-xs" />
                                    {{ $evaluation->updated_at->setTimezone($timezone)->format('d/m, H:i') }}
                                </span>
                            </button>
                            @can('delete', $evaluation)
                                {{-- Three dots: "Cancella valutazione" (asks for confirmation). --}}
                                <div class="gest-ev-sheet-more" x-on:click.outside="menu = false">
                                    <button type="button" class="gest-ev-sheet-more-btn" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-label="Altre azioni">
                                        <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                                    </button>
                                    <div class="gest-ev-sheet-menu" x-show="menu" x-cloak>
                                        <button type="button" class="gest-ev-menu-danger"
                                                wire:click="deleteEvaluationItem(@js((string) $itemKey))"
                                                wire:confirm="Cancellare la valutazione «{{ $title }}»? Non si può annullare."
                                                x-on:click="menu = false">
                                            <x-filament::icon icon="heroicon-o-trash" class="gest-icon-sm" /> Cancella valutazione
                                        </button>
                                    </div>
                                </div>
                            @endcan
                        </li>
                    @endforeach
                </ul>
                <p class="gest-ev-none" x-cloak x-show="search.trim() !== '' && ! $el.parentElement.querySelector('li:not([style*=none])')">Nessuna valutazione trovata.</p>
                @endif
        </section>

        @include('filament.gestionale.body-chart')
    </aside>

    {{-- "Nuova valutazione": the sheet to start from --}}
    @if ($canWrite)
        <div class="gest-pa-dialog-backdrop" x-show="chooser" x-cloak>
            <div class="gest-ev-chooser" role="dialog" aria-modal="true" aria-labelledby="gest-ev-chooser-title" x-on:click.outside="chooser = false"
                 x-data="{
                    sheets: @js($this->evaluationSheets()),
                    search: '', group: 'all', sort: 'recent', page: 0, perPage: 6,
                    get filtered() {
                        const term = this.search.toLowerCase().trim();
                        const list = this.sheets.filter((s) => (this.group === 'all' || s.group === this.group) && s.name.toLowerCase().includes(term));
                        return list.sort((a, b) => (b.default - a.default) || (this.sort === 'name' ? a.name.localeCompare(b.name, 'it') : b.time - a.time));
                    },
                    get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
                    get visible() { return this.filtered.slice(this.page * this.perPage, (this.page + 1) * this.perPage); },
                 }"
                 x-effect="search; group; sort; page = Math.min(page, pages - 1)">
                <header class="gest-ev-chooser-head">
                    <div>
                        <h2 id="gest-ev-chooser-title">Schede di valutazione</h2>
                        <p>Scegli la scheda per la nuova valutazione.</p>
                    </div>
                    <button type="button" x-on:click="chooser = false" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                </header>
                <div class="gest-ev-chooser-tools">
                    <label class="gest-ev-chooser-search">
                        <x-filament::icon icon="heroicon-m-magnifying-glass" class="gest-icon" />
                        <input type="search" placeholder="Cerca per nome..." x-model="search" x-on:input="page = 0" aria-label="Cerca per nome">
                    </label>
                </div>
                <div class="gest-ev-chooser-tools">
                    <div class="gest-pa-switch" role="tablist">
                        @foreach (['all' => 'Tutte', 'mine' => 'I miei', 'library' => 'Scale di valutazione'] as $key => $label)
                            <button type="button" role="tab" x-on:click="group = '{{ $key }}'; page = 0" x-bind:class="group === '{{ $key }}' && 'gest-pa-switch-on'">{{ $label }}</button>
                        @endforeach
                    </div>
                    <label class="gest-ev-sort">Ordina:
                        <select x-model="sort" x-on:change="page = 0">
                            <option value="recent">Più recenti</option>
                            <option value="name">Nome (A-Z)</option>
                        </select>
                    </label>
                </div>
                <div class="gest-ev-sheets">
                    <a href="{{ $this->evaluationEditUrl(sheet: 'vuota') }}" class="gest-ev-sheet" x-show="page === 0 && search.trim() === ''">
                        <span class="gest-ev-sheet-icon"><x-filament::icon icon="heroicon-m-plus" class="gest-icon" /></span>
                        <span class="gest-ev-sheet-text"><strong>Scheda vuota</strong><small>Crea una valutazione da zero</small></span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon" />
                    </a>
                    <template x-for="sheet in visible" x-bind:key="sheet.key">
                        <a x-bind:href="sheet.url" class="gest-ev-sheet" x-bind:class="sheet.default && 'gest-ev-sheet-default'">
                            <span class="gest-ev-sheet-icon"><x-filament::icon icon="heroicon-s-document-text" class="gest-icon" /></span>
                            <span class="gest-ev-sheet-text">
                                <strong><span x-text="sheet.name"></span>
                                    <span class="gest-ev-badge" x-show="sheet.default"><x-filament::icon icon="heroicon-s-star" class="gest-icon-xs" /> Predefinita</span>
                                </strong>
                                <small x-show="! sheet.default" x-text="sheet.date"></small>
                            </span>
                            <x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon" />
                        </a>
                    </template>
                    <p class="gest-ev-none" x-show="filtered.length === 0">Nessuna scheda trovata.</p>
                </div>
                <footer class="gest-ev-chooser-foot">
                    <span x-text="filtered.length ? (page * perPage + 1) + '–' + Math.min((page + 1) * perPage, filtered.length) + ' di ' + filtered.length : '0 schede'"></span>
                    <span class="gest-ev-pager">
                        <button type="button" x-on:click="page--" x-bind:disabled="page === 0" aria-label="Pagina precedente"><x-filament::icon icon="heroicon-m-chevron-left" class="gest-icon" /></button>
                        <button type="button" x-on:click="page++" x-bind:disabled="page >= pages - 1" aria-label="Pagina successiva"><x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon" /></button>
                    </span>
                </footer>
            </div>
        </div>

        {{-- "Invia questionario": a sheet of the Scale di valutazione --}}
        <div class="gest-pa-dialog-backdrop" x-show="questionnaire" x-cloak>
            <div class="gest-ev-chooser" role="dialog" aria-modal="true" aria-labelledby="gest-ev-questionnaire-title" x-on:click.outside="questionnaire = false"
                 x-data="{
                    sheets: @js($this->questionnaireSheets()),
                    contacts: @js($this->questionnaireContacts()),
                    search: '', subcategory: '', page: 0, perPage: 6, selected: null, sending: false,
                    {{-- The sheet whose three-dot menu is open, and the one whose "Descrizione scala" is shown. --}}
                    menu: null, described: null,
                    {{-- "Anteprima del messaggio": the channel chosen and the message, editable before sending. --}}
                    channel: null, message: '', subject: '', messageType: 'first',
                    {{-- The proposed messages of every sheet and type: replaced when the sheet or type changes, unless written by hand. --}}
                    isProposed(text) { return this.sheets.some((s) => Object.values(s.messages).includes(text)); },
                    proposeMessage() {
                        const sheet = this.sheets.find((s) => s.key === this.selected);
                        if (sheet) { this.message = sheet.messages[this.messageType]; }
                    },
                    preview(channel) {
                        if (! this.selected) { return; }
                        // The message proposed for this sheet, unless the physiotherapist has already written one.
                        if (this.message.trim() === '' || this.isProposed(this.message)) { this.proposeMessage(); }
                        if (this.subject.trim() === '') { this.subject = this.contacts.subject; }
                        this.channel = channel;
                    },
                    get filtered() {
                        const term = this.search.toLowerCase().trim();
                        const list = this.sheets.filter((s) => s.name.toLowerCase().includes(term) && (! this.subcategory || s.subcategory === this.subcategory));
                        return list.sort((a, b) => a.name.localeCompare(b.name, 'it'));
                    },
                    get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
                    get visible() { return this.filtered.slice(this.page * this.perPage, (this.page + 1) * this.perPage); },
                    async send() {
                        const channel = this.channel;
                        if (! this.selected || ! channel || this.sending || this.message.trim() === '' || (channel === 'email' && this.subject.trim() === '')) { return; }
                        this.sending = true;
                        // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
                        const tab = channel === 'whatsapp' ? window.open('', '_blank') : null;
                        const url = await $wire.sendQuestionnaire(this.selected, channel, this.message, channel === 'email' ? this.subject : null);
                        this.sending = false;
                        if (tab) { url ? (tab.location.href = url) : tab.close(); }
                        {{-- Sent ('' by email, the wa.me URL for WhatsApp): the popup closes. --}}
                        if (url !== null) { questionnaire = false; this.selected = null; this.channel = null; this.message = ''; this.subject = ''; this.messageType = 'first'; }
                    },
                 }"
                 x-effect="search; subcategory; page = Math.min(page, pages - 1)">
                <header class="gest-ev-chooser-head">
                    <div>
                        <h2 id="gest-ev-questionnaire-title" x-text="channel ? 'Anteprima del messaggio' : 'Invia questionario'">Invia questionario</h2>
                        <p x-show="! channel" class="gest-ev-questionnaire-subtitle">Scegli una scheda delle Scale di valutazione da inviare al paziente.</p>
                        <p x-show="channel" x-cloak x-text="channel === 'email' ? 'Per email a ' + contacts.emailAddress : 'Su WhatsApp al ' + contacts.mobile"></p>
                    </div>
                    <button type="button" x-on:click="questionnaire = false; channel = null" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                </header>
                {{-- Step 2: the message, editable; the link is added after it. --}}
                <div class="gest-ev-message" x-show="channel" x-cloak>
                    <p class="gest-ev-message-sheet">
                        <x-filament::icon icon="heroicon-s-document-text" class="gest-icon-sm" />
                        <span x-text="sheets.find((s) => s.key === selected)?.name"></span>
                    </p>
                    <div class="gest-ev-message-field">
                        <label for="gest-ev-message-type">Tipo messaggio</label>
                        <select id="gest-ev-message-type" x-model="messageType"
                                x-on:change="(isProposed(message) || message.trim() === '' || confirm('Sostituire il testo che hai scritto con il messaggio proposto?')) && proposeMessage()">
                            <template x-for="(label, type) in contacts.messageTypes" x-bind:key="type">
                                <option x-bind:value="type" x-text="label" x-bind:selected="type === messageType"></option>
                            </template>
                        </select>
                    </div>
                    <template x-if="channel === 'email'">
                        <div class="gest-ev-message-field">
                            <label for="gest-ev-message-subject">Oggetto</label>
                            <input id="gest-ev-message-subject" type="text" x-model="subject" x-bind:maxlength="contacts.subjectMax">
                        </div>
                    </template>
                    <label for="gest-ev-message-text">Messaggio</label>
                    <textarea id="gest-ev-message-text" rows="9" x-model="message" x-bind:maxlength="contacts.messageMax"></textarea>
                    <small class="gest-ev-message-count" x-text="message.length + ' / ' + contacts.messageMax"></small>
                    <div class="gest-ev-message-auto">
                        <strong>Aggiunto in automatico in fondo</strong>
                        <p x-show="channel === 'email'">Il pulsante «Compila il questionario» e la nota: il link vale {{ \App\Models\QuestionnaireRequest::DAYS }} giorni, si può usare una sola volta e chiede la data di nascita.</p>
                        <p x-show="channel === 'whatsapp'" x-text="contacts.linkNote"></p>
                    </div>
                    <p class="gest-ev-message-privacy">Il nome del questionario non viene scritto nel messaggio, per non rivelare dati sulla salute.</p>
                </div>

                <div class="gest-ev-chooser-step" x-show="! channel">
                <div class="gest-ev-chooser-tools gest-ev-questionnaire-tools">
                    <label class="gest-ev-chooser-search">
                        <x-filament::icon icon="heroicon-m-magnifying-glass" class="gest-icon" />
                        <input type="search" placeholder="Cerca per nome..." x-model="search" x-on:input="page = 0" aria-label="Cerca per nome">
                    </label>
                    <label class="gest-ev-sort">Sottocategoria:
                        <select x-model="subcategory" x-on:change="page = 0">
                            <option value="">Tutte</option>
                            @foreach ($this->questionnaireSubcategories() as $category => $subcategories)
                                <optgroup label="{{ $category }}">
                                    @foreach ($subcategories as $subcategory)
                                        <option value="{{ $subcategory }}">{{ \Illuminate\Support\Str::after($subcategory, ' › ') }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="gest-ev-sheets" role="radiogroup" aria-label="Scale di valutazione">
                    <template x-for="sheet in visible" x-bind:key="sheet.key">
                        <div class="gest-ev-sheet-row">
                            <button type="button" role="radio" class="gest-ev-sheet" x-bind:aria-checked="selected === sheet.key" x-bind:class="selected === sheet.key && 'gest-ev-sheet-default'" x-on:click="selected = sheet.key">
                                <span class="gest-ev-sheet-icon"><x-filament::icon icon="heroicon-s-document-text" class="gest-icon" /></span>
                                <span class="gest-ev-sheet-text">
                                    <strong x-text="sheet.name"></strong>
                                    <small x-text="sheet.date"></small>
                                </span>
                                <x-filament::icon icon="heroicon-s-check-circle" class="gest-icon gest-ev-sheet-check" x-show="selected === sheet.key" />
                            </button>
                            {{-- Three dots: "Descrizione scala", as in Schede di valutazione. --}}
                            <div class="gest-ev-sheet-more" x-on:click.outside="menu === sheet.key && (menu = null)">
                                <button type="button" class="gest-ev-sheet-more-btn" x-on:click="menu = menu === sheet.key ? null : sheet.key" x-bind:aria-expanded="menu === sheet.key" aria-label="Altre azioni">
                                    <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                                </button>
                                <div class="gest-ev-sheet-menu" x-show="menu === sheet.key" x-cloak>
                                    <button type="button" x-on:click="described = sheet; menu = null">
                                        <x-filament::icon icon="heroicon-o-information-circle" class="gest-icon-sm" /> Descrizione scala
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                    <p class="gest-ev-none" x-show="filtered.length === 0">Nessuna scheda trovata.</p>
                </div>
                <footer class="gest-ev-chooser-foot">
                    <span x-text="filtered.length ? (page * perPage + 1) + '–' + Math.min((page + 1) * perPage, filtered.length) + ' di ' + filtered.length : '0 schede'"></span>
                    <span class="gest-ev-pager">
                        <button type="button" x-on:click="page--" x-bind:disabled="page === 0" aria-label="Pagina precedente"><x-filament::icon icon="heroicon-m-chevron-left" class="gest-icon" /></button>
                        <button type="button" x-on:click="page++" x-bind:disabled="page >= pages - 1" aria-label="Pagina successiva"><x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon" /></button>
                    </span>
                </footer>
                {{-- "Descrizione scala" of a sheet, over the list. --}}
                <div class="gest-pa-dialog-backdrop gest-ev-description-backdrop" x-show="described" x-cloak x-on:keydown.escape.window="described = null">
                    <div class="gest-ev-description" role="dialog" aria-modal="true" x-on:click.outside="described = null">
                        <header class="gest-ev-chooser-head gest-ev-description-head">
                            <div>
                                <span class="gest-preview-eyebrow">Descrizione scala</span>
                                <h2 x-text="described?.name"></h2>
                            </div>
                            <button type="button" x-on:click="described = null" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                        </header>
                        <div class="gest-ev-description-body" x-html="described?.description"></div>
                    </div>
                </div>
                <p class="gest-ev-chooser-note" x-show="! contacts.birthDate">Per inviare il questionario inserisci la data di nascita del paziente: al paziente verrà chiesta per aprirlo.</p>
                </div>
                <div class="gest-ev-chooser-buttons" x-show="channel" x-cloak>
                    <button type="button" class="gest-hours-btn-light" x-on:click="channel = null">Indietro</button>
                    <button type="button" class="gest-hours-btn" x-bind:class="channel === 'whatsapp' && 'gest-ev-btn-whatsapp'" x-on:click="send()" x-bind:disabled="sending || message.trim() === '' || (channel === 'email' && subject.trim() === '')">
                        <span x-show="channel === 'email'" class="gest-ev-send-icon"><x-filament::icon icon="heroicon-m-envelope" class="gest-icon-sm" /></span>
                        <img x-show="channel === 'whatsapp'" class="gest-ev-send-icon" src="{{ asset('images/gestionale/whatsapp.png') }}" alt="" width="18" height="18">
                        <span x-text="channel === 'email' ? 'Invia' : 'Apri WhatsApp e invia'"></span>
                    </button>
                </div>
                <div class="gest-ev-chooser-buttons" x-show="! channel">
                    <button type="button" class="gest-hours-btn-light" x-on:click="questionnaire = false">Annulla</button>
                    <button type="button" class="gest-hours-btn" x-on:click="preview('email')" x-bind:disabled="! selected || sending || ! contacts.birthDate || ! contacts.email"
                            x-bind:title="contacts.email ? 'Anteprima del messaggio per email' : 'Il paziente non ha un indirizzo email'">
                        <x-filament::icon icon="heroicon-m-envelope" class="gest-icon-sm gest-ev-send-icon" /> <span class="gest-ev-desktop-only">Invia per email</span><span class="gest-ev-mobile-only">Email</span>
                    </button>
                    <button type="button" class="gest-hours-btn gest-ev-btn-whatsapp" x-on:click="preview('whatsapp')" x-bind:disabled="! selected || sending || ! contacts.birthDate || ! contacts.whatsapp"
                            x-bind:title="contacts.whatsapp ? 'Anteprima del messaggio su WhatsApp' : 'Il paziente non ha un cellulare valido'">
                        <img class="gest-ev-send-icon" src="{{ asset('images/gestionale/whatsapp.png') }}" alt="" width="18" height="18"> <span class="gest-ev-desktop-only">Invia su WhatsApp</span><span class="gest-ev-mobile-only">WhatsApp</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
