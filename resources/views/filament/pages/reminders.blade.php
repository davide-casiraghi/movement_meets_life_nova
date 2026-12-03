<x-filament-panels::page>
    <div class="gest-underline-tabs" role="tablist">
        <button type="button" role="tab" wire:click="$set('tab', 'reminders')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'reminders'])>
            Reminders
        </button>
        <button type="button" role="tab" wire:click="$set('tab', 'scheduled')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'scheduled'])>
            Scheduled messages
        </button>
    </div>

    {{-- Both tabs are still under construction. --}}
    <div wire:key="reminders-tab-{{ $tab }}">
        <x-filament::empty-state
            :icon="$tab === 'reminders' ? 'heroicon-o-bell-alert' : 'heroicon-o-paper-airplane'"
            :heading="$tab === 'reminders' ? 'Reminders: under construction' : 'Scheduled messages: under construction'"
            description="Questa sezione è in costruzione: le funzionalità non sono ancora state definite."
        />
    </div>
</x-filament-panels::page>
