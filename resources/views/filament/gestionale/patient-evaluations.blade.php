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
        @if ($evaluations->isNotEmpty())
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
                <input type="search" class="gest-ev-search" placeholder="Cerca valutazioni..." x-model="search" aria-label="Cerca valutazioni">
                <ul class="gest-ev-list">
                    @foreach ($evaluations as $evaluation)
                        @php($isScale = $evaluation instanceof \App\Models\Scales\ScaleResult)
                        @php($itemKey = $this::itemKey($evaluation))
                        @php($title = $isScale ? $evaluation->title() : $evaluation->title)
                        <li wire:key="ev-{{ $itemKey }}" x-show="@js(mb_strtolower($title)).includes(search.toLowerCase().trim())">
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
                        </li>
                    @endforeach
                </ul>
                <p class="gest-ev-none" x-cloak x-show="search.trim() !== '' && ! $el.parentElement.querySelector('li:not([style*=none])')">Nessuna valutazione trovata.</p>
            </section>
        @endif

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
                    get filtered() {
                        const term = this.search.toLowerCase().trim();
                        const list = this.sheets.filter((s) => s.name.toLowerCase().includes(term) && (! this.subcategory || s.subcategory === this.subcategory));
                        return list.sort((a, b) => a.name.localeCompare(b.name, 'it'));
                    },
                    get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
                    get visible() { return this.filtered.slice(this.page * this.perPage, (this.page + 1) * this.perPage); },
                    async send(channel) {
                        if (! this.selected || this.sending) { return; }
                        this.sending = true;
                        // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
                        const tab = channel === 'whatsapp' ? window.open('', '_blank') : null;
                        const url = await $wire.sendQuestionnaire(this.selected, channel);
                        this.sending = false;
                        if (tab) { url ? (tab.location.href = url) : tab.close(); }
                        if (url !== null || channel === 'email') { questionnaire = false; this.selected = null; }
                    },
                 }"
                 x-effect="search; subcategory; page = Math.min(page, pages - 1)">
                <header class="gest-ev-chooser-head">
                    <div>
                        <h2 id="gest-ev-questionnaire-title">Invia questionario</h2>
                        <p>Scegli una scheda delle Scale di valutazione da inviare al paziente.</p>
                    </div>
                    <button type="button" x-on:click="questionnaire = false" aria-label="Chiudi"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
                </header>
                <div class="gest-ev-chooser-tools">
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
                <div class="gest-ev-chooser-buttons">
                    <button type="button" class="gest-hours-btn-light" x-on:click="questionnaire = false">Annulla</button>
                    <button type="button" class="gest-hours-btn" x-on:click="send('email')" x-bind:disabled="! selected || sending || ! contacts.birthDate || ! contacts.email"
                            x-bind:title="contacts.email ? 'Invia il link per email' : 'Il paziente non ha un indirizzo email'">
                        <x-filament::icon icon="heroicon-m-envelope" class="gest-icon-sm" /> Invia per email
                    </button>
                    <button type="button" class="gest-hours-btn gest-ev-btn-whatsapp" x-on:click="send('whatsapp')" x-bind:disabled="! selected || sending || ! contacts.birthDate || ! contacts.whatsapp"
                            x-bind:title="contacts.whatsapp ? 'Prepara il messaggio su WhatsApp' : 'Il paziente non ha un cellulare valido'">
                        <img src="{{ asset('images/gestionale/whatsapp.png') }}" alt="" width="18" height="18"> Invia su WhatsApp
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
