{{-- "Documenti da generare" in the "Genera modulistica" modal: each form, with the eye to preview it. --}}
<ul class="gest-generate-docs">
    @foreach ($documents as $document)
        <li>
            <span>{{ $document['name'] }}</span>
            <a href="{{ $document['url'] }}" target="_blank" rel="noopener" title="Anteprima" aria-label="Anteprima di {{ $document['name'] }}">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::Eye" class="gest-generate-docs-eye" />
            </a>
        </li>
    @endforeach
</ul>
