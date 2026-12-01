{{-- "Duplica" side panel of the Calendario: pick several days to copy the event on. --}}
<aside class="gest-dup" x-show="duplicate" x-cloak aria-label="Programma eventi">
    <template x-if="duplicate">
        <div class="gest-dup-inner">
            <header class="gest-dup-head">
                <h3>Programma Eventi</h3>
                <button type="button" class="gest-evp-icon-btn" aria-label="Chiudi" x-on:click="closeDuplicate()"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
            </header>

            <div class="gest-dup-card">
                <strong x-text="duplicate.title + (duplicate.patient ? ' - ' + duplicate.patient.name : '')"></strong>
                <small x-show="duplicate.price">Valore prestazione <span x-text="duplicate.price"></span></small>
                <span>Il <span x-text="duplicate.day + ', ' + duplicate.time"></span></span>
            </div>

            <div class="gest-dup-notes" x-show="duplicate.has_notes">
                <p>Note da copiare in ogni evento duplicato</p>
                <label><input type="checkbox" x-model="copyNotes"> Copia le note</label>
            </div>

            <p class="gest-dup-hint">Seleziona tutte le date in cui vuoi creare l'evento</p>

            <div class="gest-dup-cal">
                <div class="gest-dup-cal-head">
                    <button type="button" aria-label="Mese precedente" x-on:click="shiftMonth(-1)"><x-filament::icon icon="heroicon-m-chevron-left" class="gest-icon" /></button>
                    <span>
                        <select aria-label="Mese" x-on:change="setMonth($event.target.value, month.getFullYear())">
                            @foreach (['Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'] as $i => $name)
                                <option value="{{ $i }}" x-bind:selected="month.getMonth() === {{ $i }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <select aria-label="Anno" x-on:change="setMonth(month.getMonth(), $event.target.value)">
                            <template x-for="year in years" :key="year">
                                <option x-bind:value="year" x-text="year" x-bind:selected="month.getFullYear() === year"></option>
                            </template>
                        </select>
                    </span>
                    <button type="button" aria-label="Mese successivo" x-on:click="shiftMonth(1)"><x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon" /></button>
                </div>
                <div class="gest-dup-grid">
                    @foreach (['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'] as $day)
                        <span class="gest-dup-dow">{{ $day }}</span>
                    @endforeach
                    <template x-for="cell in monthDays" :key="cell.key">
                        <button type="button" x-on:click="togglePick(cell.key)" x-text="cell.day"
                                x-bind:class="{ 'gest-dup-out': ! cell.inMonth, 'gest-dup-on': picked[cell.key], 'gest-dup-today': cell.today }"
                                x-bind:aria-pressed="!! picked[cell.key]"></button>
                    </template>
                </div>
            </div>

            <div class="gest-dup-picked" x-show="pickedList.length">
                <h4>Date selezionate #<span x-text="pickedList.length"></span></h4>
                <template x-for="row in pickedList" :key="row.key">
                    <div class="gest-dup-row">
                        <input type="time" step="300" x-model="picked[row.key].start" aria-label="Inizio">
                        <span>-</span>
                        <input type="time" step="300" x-model="picked[row.key].end" aria-label="Fine">
                        <span class="gest-dup-row-day" x-text="row.label"></span>
                    </div>
                </template>
                <div class="gest-dup-create">
                    <x-filament::button size="sm" x-on:click="createDuplicates()">Crea</x-filament::button>
                </div>
            </div>
        </div>
    </template>
</aside>
