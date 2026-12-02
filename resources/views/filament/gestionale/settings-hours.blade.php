{{-- "Orario Lavorativo" of Impostazioni > Collaboratori: the board and the editor (Alpine gestHoursBoard).
     The tab is inserted by Livewire when clicked: the board starts ignored by Alpine and is initialized
     on the next tick, when it is complete in the page (initialized while being inserted, its children
     were evaluated without its data). --}}
<div wire:ignore x-data x-init="$nextTick(() => { const board = $el.firstElementChild; board.removeAttribute('x-ignore'); delete board._x_ignore; delete board._x_ignoreSelf; Alpine.initTree(board) })">
<div x-ignore x-data="gestHoursBoard(@js($this->professionalsBoard()))" class="gest-hours">
    <div class="gest-team-bar">
        <strong>Orario settimanale</strong>
        <div class="gest-hours-tools">
            <div class="gest-hours-filter" x-on:click.outside="filterOpen = false">
                <button type="button" class="gest-hours-filter-btn" x-on:click="filterOpen = ! filterOpen">
                    <x-filament::icon icon="heroicon-s-users" class="gest-icon-sm" />
                    <strong>Professionisti</strong> <span x-text="selected.length + ' di ' + pros.length"></span>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-sm" />
                </button>
                <div class="gest-hours-filter-menu" x-show="filterOpen" x-cloak x-transition.opacity>
                    <input type="search" class="gest-hours-search" placeholder="Cerca per nome" x-model="search">
                    <div class="gest-seg gest-seg-wide">
                        <button type="button" class="gest-seg-btn" x-bind:class="scope === 'active' && 'gest-seg-btn-active'" x-on:click="scope = 'active'" x-text="'Attivi · ' + count('active')"></button>
                        <button type="button" class="gest-seg-btn" x-bind:class="scope === 'inactive' && 'gest-seg-btn-active'" x-on:click="scope = 'inactive'" x-text="'Non attivi · ' + count('inactive')"></button>
                        <button type="button" class="gest-seg-btn" x-bind:class="scope === 'all' && 'gest-seg-btn-active'" x-on:click="scope = 'all'" x-text="'Tutti · ' + count('all')"></button>
                    </div>
                    <div class="gest-hours-filter-row">
                        <span x-text="listed().length + ' professionisti'"></span>
                        <span>
                            <button type="button" class="gest-link" x-on:click="selectListed()">Seleziona tutti</button>
                            <button type="button" class="gest-link gest-link-gray" x-on:click="selected = []">Deseleziona</button>
                        </span>
                    </div>
                    <template x-for="pro in listed()" :key="pro.id">
                        <label class="gest-hours-filter-item">
                            <input type="checkbox" x-bind:value="pro.id" x-bind:checked="selected.includes(pro.id)" x-on:change="toggle(pro.id)">
                            <span class="gest-dot" x-bind:style="{ background: pro.color }"></span>
                            <span class="gest-hours-filter-name" x-text="pro.name"></span>
                            <span class="gest-hours-filter-total" x-text="fmt(weekMinutes(pro.hours))"></span>
                        </label>
                    </template>
                </div>
            </div>
            <div class="gest-seg">
                <button type="button" class="gest-seg-btn" x-bind:class="view === 'pro' && 'gest-seg-btn-active'" x-on:click="view = 'pro'">Per professionista</button>
                <button type="button" class="gest-seg-btn" x-bind:class="view === 'day' && 'gest-seg-btn-active'" x-on:click="view = 'day'">Per giorno</button>
            </div>
        </div>
    </div>

    <div class="gest-hours-grid" x-bind:class="view === 'day' && 'gest-hours-dayview'">
        <div class="gest-hours-row gest-hours-head">
            <div x-text="view === 'pro' ? 'Professionista' : 'Giorno'"></div>
            <div x-text="view === 'pro' ? 'Giorno' : 'Professionista'"></div>
            <div class="gest-hours-scale"><template x-for="h in ticks"><span x-text="String(h).padStart(2, '0')" x-bind:style="{ left: pct(h * 60) + '%' }"></span></template></div>
            <div class="gest-hours-total">Ore</div>
        </div>

        <template x-if="visible().length === 0">
            <div class="gest-team-empty">Nessun professionista selezionato.</div>
        </template>

        {{-- Per professionista --}}
        <template x-if="view === 'pro'">
            <div>
                <template x-for="pro in visible()" :key="'p' + pro.id">
                    <div class="gest-hours-block">
                        <div class="gest-hours-owner">
                            <div class="gest-hours-owner-name">
                                <span class="gest-dot" x-bind:style="{ background: pro.color }"></span>
                                <span x-text="pro.name" class="gest-truncate"></span>
                                <button type="button" class="gest-hours-edit" title="Modifica orario" x-on:click="openEditor(pro)"><x-filament::icon icon="heroicon-s-pencil" class="gest-icon" /></button>
                            </div>
                            <div class="gest-hours-owner-sub" x-text="workDays(pro.hours) + ' giorni · ' + fmt(weekMinutes(pro.hours))"></div>
                        </div>
                        <div>
                            <template x-for="day in days" :key="day.n">
                                <div class="gest-hours-row gest-hours-row-sub">
                                    <div x-text="day.name"></div>
                                    <div class="gest-hours-line">
                                        <template x-if="(pro.hours[day.n] || []).length === 0"><span class="gest-hours-off">Non disponibile</span></template>
                                        <template x-for="r in (pro.hours[day.n] || [])"><span class="gest-hours-bar" x-bind:style="barStyle(r, pro.color)" x-text="label(r)"></span></template>
                                    </div>
                                    <div class="gest-hours-total" x-text="fmt(dayMinutes(pro.hours[day.n]))"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- Per giorno --}}
        <template x-if="view === 'day'">
            <div>
                <template x-for="day in days" :key="'d' + day.n">
                    <div class="gest-hours-block">
                        <div class="gest-hours-owner"><div class="gest-hours-owner-name" x-text="day.name"></div></div>
                        <div>
                            <template x-for="pro in visible()" :key="day.n + '-' + pro.id">
                                <div class="gest-hours-row gest-hours-row-sub">
                                    <div class="gest-hours-owner-name"><span class="gest-dot" x-bind:style="{ background: pro.color }"></span><span x-text="pro.name" class="gest-truncate"></span></div>
                                    <div class="gest-hours-line">
                                        <template x-if="(pro.hours[day.n] || []).length === 0"><span class="gest-hours-off">Non disponibile</span></template>
                                        <template x-for="r in (pro.hours[day.n] || [])"><span class="gest-hours-bar" x-bind:style="barStyle(r, pro.color)" x-text="label(r)"></span></template>
                                    </div>
                                    <div class="gest-hours-total" x-text="fmt(dayMinutes(pro.hours[day.n]))"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Editor --}}
    <template x-teleport="body">
        <div class="gest-hours-modal-ctn" x-show="editor.open" x-cloak x-on:keydown.escape.window="editor.open = false">
            <div class="gest-hours-modal-bg" x-on:click="editor.open = false"></div>
            <div class="gest-hours-modal" role="dialog" aria-modal="true">
                <div class="gest-hours-modal-head">
                    <div>
                        <div class="gest-hours-eyebrow">Professionista</div>
                        <div class="gest-hours-modal-title" x-text="editor.pro?.name"></div>
                        <div class="gest-hours-modal-email" x-text="editor.pro?.email"></div>
                    </div>
                    <button type="button" class="gest-hours-close" x-on:click="editor.open = false" aria-label="Chiudi"><x-filament::icon icon="heroicon-o-x-mark" class="gest-icon" /></button>
                </div>
                <nav class="gest-team-tabs gest-hours-modal-tabs">
                    <button type="button" class="gest-team-tab" x-bind:class="editor.tab === 'fees' && 'gest-team-tab-active'" x-on:click="editor.tab = 'fees'">Compensi</button>
                    <button type="button" class="gest-team-tab" x-bind:class="editor.tab === 'hours' && 'gest-team-tab-active'" x-on:click="editor.tab = 'hours'">Orario Lavorativo</button>
                </nav>
                <div class="gest-hours-modal-body">
                    <div x-show="editor.tab === 'fees'" class="gest-wip-box">
                        <div class="gest-wip-title">In arrivo</div>
                        <div class="gest-wip-text">Gli accordi sui compensi saranno disponibili a breve.</div>
                    </div>
                    <div x-show="editor.tab === 'hours'">
                        <div class="gest-hours-row gest-hours-head gest-hours-row-edit">
                            <div>Giorno</div>
                            <div class="gest-hours-scale"><template x-for="h in ticks"><span x-text="String(h).padStart(2, '0')" x-bind:style="{ left: pct(h * 60) + '%' }"></span></template></div>
                            <div class="gest-hours-total">Ore</div>
                        </div>
                        <template x-for="day in days" :key="'e' + day.n">
                            <div class="gest-hours-edit-day" x-bind:class="editor.days[day.n].on && 'gest-hours-edit-day-on'">
                                <div class="gest-hours-row gest-hours-row-edit">
                                    <label class="gest-hours-day-toggle">
                                        <input type="checkbox" role="switch" class="gest-switch" x-bind:checked="editor.days[day.n].on" x-on:change="toggleDay(day.n)">
                                        <span x-text="day.name"></span>
                                    </label>
                                    <div class="gest-hours-line">
                                        <template x-if="! editor.days[day.n].on"><span class="gest-hours-off">Non disponibile</span></template>
                                        <template x-for="r in editor.days[day.n].on ? editor.days[day.n].ranges : []"><span class="gest-hours-bar" x-bind:style="barStyle([r.from, r.to], editor.pro?.color)" x-text="label([r.from, r.to])"></span></template>
                                    </div>
                                    <div class="gest-hours-total" x-text="editor.days[day.n].on ? fmt(dayMinutes(editor.days[day.n].ranges.map(r => [r.from, r.to]))) : '—'"></div>
                                </div>
                                <div class="gest-hours-ranges" x-show="editor.days[day.n].on">
                                    <template x-for="(r, i) in editor.days[day.n].ranges" :key="i">
                                        <span class="gest-hours-range">
                                            <select class="gest-hours-time" x-model="r.from" aria-label="Dalle"><template x-for="t in times"><option x-bind:value="t" x-text="t" x-bind:selected="t === r.from"></option></template></select>
                                            <span>–</span>
                                            <select class="gest-hours-time" x-model="r.to" aria-label="Alle"><template x-for="t in times"><option x-bind:value="t" x-text="t" x-bind:selected="t === r.to"></option></template></select>
                                            <button type="button" class="gest-hours-remove" title="Elimina fascia" x-on:click="removeRange(day.n, i)"><x-filament::icon icon="heroicon-o-trash" class="gest-icon" /></button>
                                        </span>
                                    </template>
                                    <button type="button" class="gest-hours-add" x-show="editor.days[day.n].ranges.length < 6" x-on:click="addRange(day.n)"><x-filament::icon icon="heroicon-m-plus" class="gest-icon-sm" /> Aggiungi fascia</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="gest-hours-modal-foot">
                    <div class="gest-hours-week">Totale settimanale <strong x-text="fmt(editorWeekMinutes())"></strong></div>
                    <div class="gest-hours-error" x-show="editor.error" x-text="editor.error"></div>
                    <div class="gest-hours-modal-buttons">
                        <button type="button" class="gest-hours-btn-light" x-on:click="editor.open = false">Chiudi</button>
                        <button type="button" class="gest-hours-btn" x-on:click="save()" x-bind:disabled="editor.saving">Salva</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
</div>
