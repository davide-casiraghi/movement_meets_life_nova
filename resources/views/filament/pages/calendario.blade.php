<x-filament-panels::page>
    @vite('resources/js/gestionale-calendar.js')

    @php
        $professionals = \App\Filament\Pages\Calendario::professionalOptions();
        $calendarLabels = auth()->user()?->can('viewAny', \App\Models\Label::class) ? \App\Filament\Pages\Calendario::calendarLabelOptions() : [];
    @endphp

    <div
        class="gest-calendar"
        x-data="gestionaleCalendar({ $wire, initialView: 'timeGridWeek', initialDate: @js($this->initialDate) })"
    >
        <div class="gest-calendar-toolbar">
            <div class="gest-calendar-toolbar-left">
                <x-filament::button
                    icon="heroicon-o-share"
                    icon-position="after"
                    tooltip="In arrivo: calendari condivisi con i colleghi"
                    disabled
                >
                    Aggiungi collega
                </x-filament::button>

                <button type="button" class="gest-btn-dark" x-on:click="today()">Oggi</button>

                <button type="button" class="gest-icon-btn" x-on:click="prev()" aria-label="Periodo precedente">
                    <x-filament::icon icon="heroicon-o-chevron-left" class="gest-icon" />
                </button>
                <button type="button" class="gest-icon-btn" x-on:click="next()" aria-label="Periodo successivo">
                    <x-filament::icon icon="heroicon-o-chevron-right" class="gest-icon" />
                </button>
            </div>

            <h2 class="gest-calendar-title" x-text="title"></h2>

            <div class="gest-calendar-toolbar-right">
                <select class="gest-select" x-bind:value="view" x-on:change="changeView($event.target.value)" aria-label="Vista">
                    <option value="timeGridDay">Giorno</option>
                    <option value="timeGridWeek">Settimana</option>
                    <option value="dayGridMonth">Mese</option>
                    <option value="listWeek">Programma</option>
                </select>

                <button type="button" class="gest-icon-btn gest-cf-toggle" x-on:click="toggleFilters()" x-bind:class="{ 'gest-cf-toggle-on': filtersOpen }" aria-label="Filtri calendario" title="Filtri calendario" x-bind:aria-expanded="filtersOpen">
                    <x-filament::icon icon="heroicon-s-funnel" class="gest-icon" />
                    <span class="gest-cf-badge" x-show="activeFilters" x-text="activeFilters" x-cloak></span>
                </button>

                <span class="gest-cal-more" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" class="gest-icon-btn" x-on:click="open = ! open" aria-label="Altre azioni" title="Altre azioni" aria-haspopup="true" x-bind:aria-expanded="open">
                        <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                    </button>
                    <span class="gest-cal-more-menu" x-show="open" x-cloak>
                        <button type="button" x-on:click="open = false; printCalendar()">
                            <x-filament::icon icon="heroicon-o-printer" class="gest-icon" /> Stampa
                        </button>
                    </span>
                </span>

                {{-- With a cell selected the event starts there, else at the next quarter of an hour. --}}
                <x-filament::button icon="heroicon-o-plus" class="gest-cal-new" x-on:click="createAtSelection() || $wire.mountAction('createEvent')">
                    Nuovo evento
                </x-filament::button>
            </div>
        </div>

        <div class="gest-calendar-main">
            <div class="gest-calendar-body" wire:ignore>
                <div x-ref="calendar"></div>
            </div>

            @include('filament.gestionale.calendar-duplicate')
            @include('filament.gestionale.calendar-filters')
        </div>

        @can('viewAny', \App\Models\RsaDay::class)
            <div class="gest-calendar-below">
                <x-filament::button tag="a" :href="\App\Filament\Pages\GiornateRsa::getUrl()" icon="heroicon-o-building-office-2" color="gray" outlined>
                    Giornate RSA
                </x-filament::button>
            </div>
        @endcan

        @include('filament.gestionale.calendar-event-popover')

        @include('filament.gestionale.calendar-context-menu')
    </div>
</x-filament-panels::page>
