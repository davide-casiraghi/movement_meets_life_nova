{{-- "Invio documento per email": which document, for whom. --}}
<div class="gest-send-summary">
    <div><strong>Documento:</strong> {{ $proforma?->display_number }}</div>
    <div><strong>Paziente:</strong> {{ $proforma?->customer['name'] ?? '' }}</div>
</div>
