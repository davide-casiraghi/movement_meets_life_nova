{{-- Top of the sidebar, right of "Gestionale fisioterapia": the clock icon to Reminders / Scheduled messages. --}}
@if (\App\Filament\Pages\Reminders::canAccess())
    <a href="{{ \App\Filament\Pages\Reminders::getUrl() }}"
       @class(['gest-reminders-button', 'gest-reminders-button-active' => request()->routeIs(\App\Filament\Pages\Reminders::getRouteName())])
       title="Reminders e Scheduled messages"
       aria-label="Reminders e Scheduled messages">
        <x-filament::icon icon="heroicon-o-clock" class="gest-reminders-icon" />
    </a>
@endif
