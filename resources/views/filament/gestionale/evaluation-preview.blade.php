{{-- Body of the "Anteprima" modal of a Schede di valutazione sheet: the sheet on a page (sanitized HTML). --}}
<div class="gest-sheet-preview-wrap">
    <div class="gest-sheet-preview">{!! \App\Support\TemplateHtml::sanitize($html, images: true) !!}</div>
</div>
