{{-- Firma elettronica, step "Lettura e consensi": the forms filled with the patient's data (ManagesSignedDocuments). --}}
<div class="gest-sign-text">
    @forelse ($documents as $document)
        <article class="gest-sign-doc" wire:key="sign-doc-{{ $document['key'] }}">
            <h3 class="gest-sign-doc-title">{{ $document['name'] }}</h3>
            <div class="gest-sign-doc-body">{!! $document['html'] !!}</div>
        </article>
    @empty
        <p class="gest-sign-text-empty">Scegli i documenti da firmare.</p>
    @endforelse
</div>
