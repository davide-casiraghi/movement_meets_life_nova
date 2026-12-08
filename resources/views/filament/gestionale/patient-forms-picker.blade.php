{{--
    "Genera modulistica" of the patient page: "Genera o firma un modulo". The forms (I tuoi moduli,
    Libreria Standard) with search, pages of 10, the eye for the preview filled with the patient's
    data (inside the modal: the selection stays) and "Genera" / "Firma" for the selected ones.
--}}
<div class="gest-fp"
     x-data="{
        forms: @js($forms),
        search: '',
        selected: [],
        page: 0,
        perPage: 10,
        preview: null,
        get filtered() { const q = this.search.trim().toLowerCase(); return q ? this.forms.filter((f) => f.name.toLowerCase().includes(q)) : this.forms; },
        get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
        get shown() { return this.filtered.slice(this.page * this.perPage, (this.page + 1) * this.perPage); },
        get range() { const n = this.filtered.length; return n ? (this.page * this.perPage + 1) + '–' + Math.min(n, (this.page + 1) * this.perPage) + ' di ' + n : '0 di 0'; },
        groupStarts(index) { return index === 0 || this.shown[index - 1].group !== this.shown[index].group; },
        toggle(key) { this.selected = this.selected.includes(key) ? this.selected.filter((k) => k !== key) : [...this.selected, key]; },
     }"
     x-init="$watch('search', () => page = 0)">

    {{-- The list --}}
    <div x-show="! preview">
        <label class="gest-fp-search">
            <x-filament::icon icon="heroicon-m-magnifying-glass" class="gest-icon" />
            <input type="search" x-model="search" placeholder="Cerca per nome" aria-label="Cerca per nome">
        </label>

        <ul class="gest-fp-list">
            <template x-for="(form, index) in shown" :key="form.key">
                <li>
                    <div class="gest-fp-group" x-show="groupStarts(index)" x-text="form.group"></div>
                    <div class="gest-fp-row" :class="! form.ready && 'gest-fp-row-off'">
                        <label class="gest-fp-check">
                            <input type="checkbox" :checked="selected.includes(form.key)" :disabled="! form.ready" x-on:change="toggle(form.key)">
                            <span x-text="form.name"></span>
                            <em x-show="! form.ready">(senza testo)</em>
                        </label>
                        <button type="button" class="gest-fp-eye" x-show="form.ready" x-on:click="preview = form" :aria-label="'Anteprima di ' + form.name" title="Anteprima">
                            <x-filament::icon icon="heroicon-s-eye" class="gest-icon" />
                        </button>
                    </div>
                </li>
            </template>
            <li class="gest-fp-empty" x-show="filtered.length === 0">Nessun modulo trovato.</li>
        </ul>

        <div class="gest-fp-pages">
            <button type="button" x-on:click="page--" :disabled="page === 0">Precedente</button>
            <span x-text="range"></span>
            <button type="button" x-on:click="page++" :disabled="page >= pages - 1">Successiva</button>
        </div>
    </div>

    {{-- The preview of one form, filled with the patient's data --}}
    <div x-show="preview" x-cloak class="gest-fp-preview">
        <div class="gest-fp-preview-head">
            <button type="button" class="gest-fp-back" x-on:click="preview = null">
                <x-filament::icon icon="heroicon-m-arrow-left" class="gest-icon" /> Torna ai moduli
            </button>
            <span class="gest-fp-preview-source" x-text="preview?.group"></span>
        </div>
        <div class="gest-fp-preview-name" x-text="preview?.name"></div>
        <div class="gest-preview-frame">
            <template x-if="preview"><iframe :src="preview.url + '#view=FitH'" title="Anteprima del modulo"></iframe></template>
        </div>
    </div>

    <div class="gest-fp-foot">
        <span x-text="selected.length ? selected.length + (selected.length === 1 ? ' selezionato' : ' selezionati') : ''"></span>
        <div class="gest-fp-buttons">
            <x-filament::button color="primary" outlined x-bind:disabled="selected.length === 0" x-on:click="$wire.openPatientForms('generate', selected)">Genera</x-filament::button>
            <x-filament::button color="primary" x-bind:disabled="selected.length === 0" x-on:click="$wire.openPatientForms('sign', selected)">Firma</x-filament::button>
        </div>
    </div>
</div>
