{{-- A scale filled in by the physiotherapist: App\Filament\Resources\Patients\Pages\PatientScaleEditor. --}}
<x-filament-panels::page>
    <div class="gest-scale-page">
        <header class="gest-scale-page-head">
            <p class="gest-preview-eyebrow">Scala di valutazione · {{ $this->patient()->full_name }}</p>
            <h1>{{ $this->scale()::name() }}</h1>
        </header>
        <div class="gest-sheet-preview">
            @include('filament.gestionale.scales.scale', ['scale' => $this->scale(), 'mode' => 'edit'])
        </div>
    </div>
</x-filament-panels::page>
