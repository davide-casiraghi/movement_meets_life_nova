<x-filament-panels::page>
    <div class="gest-underline-tabs" role="tablist">
        <button type="button" role="tab" wire:click="$set('tab', 'reminders')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'reminders'])>
            Reminders
        </button>
        <button type="button" role="tab" wire:click="$set('tab', 'scheduled')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'scheduled'])>
            Scheduled messages
        </button>
    </div>

    <div wire:key="reminders-tab-{{ $tab }}">
        @if ($tab === 'reminders')
            @vite('resources/js/gestionale-reminders.js')

            {{-- The personal reminders, in a calendar like the one of the Calendario. --}}
            <div class="gest-calendar gest-reminders" x-data="gestionaleReminders({ $wire, initialView: 'timeGridWeek' })">
                <div class="gest-calendar-toolbar">
                    <div class="gest-calendar-toolbar-left">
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
                        <label class="gest-check">
                            <input type="checkbox" x-model="showDone" x-on:change="refetch()">
                            Mostra fatti
                        </label>

                        <select class="gest-select" x-bind:value="view" x-on:change="changeView($event.target.value)" aria-label="Vista">
                            <option value="timeGridDay">Giorno</option>
                            <option value="timeGridWeek">Settimana</option>
                            <option value="dayGridMonth">Mese</option>
                            <option value="listWeek">Programma</option>
                        </select>

                        <x-filament::button icon="heroicon-o-plus" x-on:click="$wire.mountAction('createReminder')">
                            Nuovo reminder
                        </x-filament::button>
                    </div>
                </div>

                <div class="gest-calendar-main">
                    <div class="gest-calendar-body" wire:ignore>
                        <div x-ref="calendar"></div>
                    </div>
                </div>
            </div>
        @else
            {{-- Still under construction. --}}
            <x-filament::empty-state
                icon="heroicon-o-paper-airplane"
                heading="Scheduled messages: under construction"
                description="Questa sezione è in costruzione: le funzionalità non sono ancora state definite."
            />
        @endif
    </div>
</x-filament-panels::page>
