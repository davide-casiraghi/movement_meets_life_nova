{{-- Title of Reminders with the "i": what automatic WhatsApp messages would need (App\Filament\Pages\Reminders::getHeading). --}}
<span class="gest-heading-info">
    Reminders
    <span class="gest-heading-info-icon" tabindex="0" role="img"
          aria-label="{{ $tip }}"
          x-data x-tooltip="{ content: @js($tip), theme: $store.theme, placement: 'bottom-start' }">
        <x-filament::icon icon="heroicon-o-information-circle" class="gest-icon" />
    </span>
</span>
