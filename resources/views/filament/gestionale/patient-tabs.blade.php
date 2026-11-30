{{-- Tabs of the patient page (App\Filament\Resources\Patients\Pages\ViewPatient). --}}
<nav class="gest-patient-tabs" role="tablist">
    @foreach (\App\Filament\Resources\Patients\Pages\ViewPatient::TABS as $key => [$label, $icon])
        <button type="button" role="tab" aria-selected="{{ $this->tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" @class(['gest-patient-tab', 'gest-patient-tab-active' => $this->tab === $key])>
            <x-filament::icon :icon="$icon" class="gest-icon" /> {{ $label }}
        </button>
    @endforeach
</nav>
