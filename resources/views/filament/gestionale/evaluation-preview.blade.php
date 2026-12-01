{{-- Body of the "Anteprima" modal of a Schede di valutazione sheet (sanitized HTML). --}}
<div class="gest-sheet-preview">{!! \App\Support\TemplateHtml::sanitize($html, images: true) !!}</div>
