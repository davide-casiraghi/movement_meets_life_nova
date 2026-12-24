{{-- Clienti: the tabs "Pazienti" (PatientResource) and "Anagrafica RSA" (RsaFacilityResource). --}}
<nav class="gest-tabs gest-clients-tabs" aria-label="Clienti">
    <a href="{{ \App\Filament\Resources\Patients\PatientResource::getUrl('index') }}" @class(['gest-tab', 'gest-tab-active' => ! $rsa])>Pazienti</a>
    @can('viewAny', \App\Models\RsaFacility::class)
        <a href="{{ \App\Filament\Resources\RsaFacilities\RsaFacilityResource::getUrl('index') }}" @class(['gest-tab', 'gest-tab-active' => $rsa])>Anagrafica RSA</a>
    @endcan
</nav>
