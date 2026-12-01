{{-- "Fatture" tab of the patient page: the patient's invoices and proformas. --}}
@php($documents = $this->patientInvoices())
@php($patientId = $this->getRecord()->getKey())

<div class="gest-patient-invoices">
    <h3>Lista fatture</h3>

    @if ($documents->isEmpty())
        <p class="gest-patient-invoices-lead">Il cliente non ha ancora nessuna fattura registrata</p>
        @include('filament.gestionale.empty-illustration')
        @can('create', \App\Models\Invoice::class)
            <x-filament::button tag="a" :href="\App\Filament\Resources\Invoices\InvoiceResource::getUrl('create', ['patient' => $patientId])">Crea la prima fattura</x-filament::button>
        @endcan
    @else
        <table class="gest-patient-invoices-table">
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Stato</th>
                    <th class="gest-num">Totale</th>
                    <th><span class="gest-sr-only">Azioni</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($documents as $document)
                    <tr wire:key="patient-invoice-{{ $document->id }}">
                        <td class="gest-strong">{{ $document->display_number }}</td>
                        <td>{{ $document->issued_on?->format('d-m-Y') }}</td>
                        <td><span class="gest-patient-invoices-type">{{ $document->isProforma() ? 'Proforma' : 'Fattura' }}</span></td>
                        <td>
                            @if ($document->isProforma())
                                <span @class(['gest-patient-invoices-state', 'gest-ok' => $document->accepted])>{{ $document->accepted ? 'Accettato' : 'Non accettato' }}</span>
                            @else
                                <span @class(['gest-patient-invoices-state', 'gest-ok' => $document->paid])>{{ $document->paid ? 'Pagata' : 'Da incassare' }}</span>
                            @endif
                        </td>
                        <td class="gest-num gest-strong">{{ number_format((float) $document->total, 2, ',', '.') }} €</td>
                        <td class="gest-num">
                            @if ($document->isProforma())
                                <a href="{{ $this->proformaPdfUrl($document) }}" target="_blank" rel="noopener" class="gest-link">Apri PDF</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
