{{-- "Descrizione scala": what the scale is for, for the physiotherapist. --}}
<div class="gest-scale-description">
    <dl>
        <div><dt>Categoria</dt><dd>{{ $scale::category() }} › {{ $scale::subcategory() }}</dd></div>
        <div><dt>Cosa valuta</dt><dd>{{ $scale::assesses() }}</dd></div>
        <div><dt>Popolazione</dt><dd>{{ $scale::population() }}</dd></div>
        <div><dt>Compilazione</dt><dd>{{ $scale::therapistOnly() ? ($scale::isPerformanceTest() ? 'Test di performance, eseguito dal terapista' : 'Test osservazionale, eseguito dal terapista') : 'Questionario, compilabile anche dal paziente' }}</dd></div>
        @if ($scale::completionTime())
            <div><dt>Tempo</dt><dd>{{ $scale::completionTime() }}</dd></div>
        @endif
    </dl>
    @if ($scale::description())
        @foreach (preg_split('/\n\s*\n/', $scale::description()) as $paragraph)
            <p>{{ $paragraph }}</p>
        @endforeach
    @else
        <p class="gest-scale-description-empty">Descrizione non ancora disponibile.</p>
    @endif
</div>
