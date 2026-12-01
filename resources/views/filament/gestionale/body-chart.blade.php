{{-- "Body chart" card of the Valutazioni tab and its editor (Alpine component gestBodyChart). --}}
@php($chart = $this->latestBodyChart())
@php($image = file_exists(public_path('images/gestionale/body-chart.jpg')) ? asset('images/gestionale/body-chart.jpg') : null)
@php($canDraw = auth()->user()->can('create', \App\Models\BodyChart::class))
@php($chartData = $chart ? ['id' => $chart->id, 'elements' => $chart->elements] : null)

<section class="gest-ev-card" x-data="gestBodyChart({ width: {{ \App\Models\BodyChart::WIDTH }}, height: {{ \App\Models\BodyChart::HEIGHT }} })" wire:key="body-chart-{{ $chart?->id ?? 'none' }}-{{ $chart?->updated_at?->timestamp }}">
    <header class="gest-ev-card-head">
        <h3>Body chart</h3>
        @if ($canDraw)
            <span class="gest-ev-card-tools">
                <button type="button" class="gest-dy-new" x-on:click="start(null)"><x-filament::icon icon="heroicon-m-plus" class="gest-icon" /> Nuova</button>
                <button type="button" class="gest-dy-new" x-on:click="start(@js($chartData))"><x-filament::icon icon="heroicon-m-arrows-pointing-out" class="gest-icon" /> Apri</button>
            </span>
        @endif
    </header>
    @if ($image || $chart)
        @include('filament.gestionale.body-chart-svg', ['elements' => $chart?->elements ?? [], 'image' => $image, 'class' => 'gest-bc-thumb'])
    @else
        <p class="gest-ev-bodychart-missing">L'immagine della sagoma sarà aggiunta a breve.</p>
    @endif

    {{-- Editor --}}
    <template x-teleport="body">
        <div class="gest-pa-dialog-backdrop gest-bc-backdrop" x-show="open" x-cloak x-on:keydown.escape.window="if (open && ! typing) close()">
            <div class="gest-bc" role="dialog" aria-modal="true" aria-label="Body chart">
                <div class="gest-bc-toolbar" role="toolbar" aria-label="Strumenti">
                    <button type="button" title="Seleziona" aria-label="Seleziona" x-on:click="setTool('select')" x-bind:class="tool === 'select' && 'gest-bc-on'">
                        <svg viewBox="0 0 24 24" class="gest-bc-ico" fill="currentColor" aria-hidden="true"><path d="M10.5 2.5a1.5 1.5 0 0 1 1.5 1.5v6.2h.6V3.2a1.5 1.5 0 0 1 3 0v7h.6V4.5a1.5 1.5 0 0 1 3 0v6.2h.5V7a1.5 1.5 0 0 1 3 0v7.5c0 4.1-3.1 7.5-7.2 7.5h-1.6c-2.2 0-4.2-1-5.6-2.7L2.6 13.9a1.6 1.6 0 0 1 2.3-2.1L9 15.2V4a1.5 1.5 0 0 1 1.5-1.5Z"/></svg>
                    </button>
                    <button type="button" title="Testo" aria-label="Testo" x-on:click="setTool('text')" x-bind:class="tool === 'text' && 'gest-bc-on'"><span class="gest-bc-t">T</span></button>
                    <button type="button" title="Pennello" aria-label="Pennello" x-on:click="setTool('brush')" x-bind:class="tool === 'brush' && 'gest-bc-on'">
                        <svg viewBox="0 0 24 24" class="gest-bc-ico" fill="currentColor" aria-hidden="true"><path d="M20.7 3.3a1.6 1.6 0 0 0-2.2 0l-9 9 2.2 2.2 9-9a1.6 1.6 0 0 0 0-2.2ZM7.8 14.1c-1.9 0-3.3 1.5-3.3 3.3 0 1.2-1 2.1-2.2 2.1.9 1.3 2.6 2 4.3 2 2.5 0 4.5-2 4.5-4.4l-3.3-3Z"/></svg>
                    </button>
                    <span class="gest-bc-pal-wrap" x-on:click.outside="palette = false">
                        <button type="button" title="Tavolozza" aria-label="Tavolozza: spessore, colore e opacità" x-on:click="palette = ! palette" x-bind:class="palette && 'gest-bc-on'" x-bind:style="'box-shadow: inset 0 -4px 0 ' + color">
                            <svg viewBox="0 0 24 24" class="gest-bc-ico" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12 2.5C6.5 2.5 2.5 6.6 2.5 11.7c0 5.2 4.2 9.8 9.3 9.8 1.5 0 2.4-1 2.4-2.2 0-.6-.2-1-.5-1.4-.3-.4-.5-.8-.5-1.3 0-1.1.9-1.9 2-1.9h2.3c2.8 0 5-2.3 5-5.1 0-4.2-4.3-7.1-10.5-7.1ZM7 13.2a1.6 1.6 0 1 0 0-3.2 1.6 1.6 0 0 0 0 3.2Zm2.6-4.4a1.6 1.6 0 1 0 0-3.2 1.6 1.6 0 0 0 0 3.2Zm5-.1a1.6 1.6 0 1 0 0-3.2 1.6 1.6 0 0 0 0 3.2Zm3.6 3.2a1.6 1.6 0 1 0 0-3.2 1.6 1.6 0 0 0 0 3.2Z"/></svg>
                        </button>
                        <div class="gest-bc-palette" x-show="palette" x-cloak x-transition.opacity>
                            <p>Spessore</p>
                            <div class="gest-bc-widths">
                                @foreach (\App\Models\BodyChart::WIDTHS as $i => $size)
                                    <button type="button" x-on:click="width = {{ $size }}" x-bind:class="width === {{ $size }} && 'gest-bc-on'" aria-label="Spessore {{ ['sottile', 'medio', 'spesso'][$i] }}">
                                        <i x-bind:style="{ background: color }" style="width: {{ 8 + $i * 7 }}px; height: {{ 8 + $i * 7 }}px"></i>
                                    </button>
                                @endforeach
                            </div>
                            <p>Colore</p>
                            <div class="gest-bc-colors">
                                @foreach (\App\Models\BodyChart::COLORS as $swatch)
                                    <button type="button" style="background: {{ $swatch }}" x-on:click="color = '{{ $swatch }}'" x-bind:class="color === '{{ $swatch }}' && 'gest-bc-on'" aria-label="Colore {{ $swatch }}"></button>
                                @endforeach
                            </div>
                            <p>Opacità</p>
                            <input type="range" min="0.1" max="1" step="0.05" x-model.number="opacity" aria-label="Opacità">
                        </div>
                    </span>
                    <button type="button" title="Elimina gli elementi selezionati" aria-label="Elimina gli elementi selezionati" x-on:click="removeSelected()" x-bind:disabled="! selected.length">
                        <x-filament::icon icon="heroicon-s-trash" class="gest-bc-ico" />
                    </button>
                </div>

                <div class="gest-bc-canvas" x-bind:class="'gest-bc-tool-' + tool">
                    <svg x-ref="svg" viewBox="0 0 {{ \App\Models\BodyChart::WIDTH }} {{ \App\Models\BodyChart::HEIGHT }}" class="gest-bc-svg" x-on:pointerdown="down($event)" x-on:pointermove="move($event)" x-on:pointerup="up()" x-on:pointercancel="up()">
                        @if ($image)
                            <image href="{{ $image }}" x="0" y="0" width="{{ \App\Models\BodyChart::WIDTH }}" height="{{ \App\Models\BodyChart::HEIGHT }}" preserveAspectRatio="xMidYMid meet" />
                        @endif
                        <g x-ref="layer"></g>
                        <g x-ref="overlay"></g>
                    </svg>
                    <input type="text" x-ref="textInput" class="gest-bc-text-input" x-show="typing" x-cloak maxlength="200"
                           x-bind:style="typing && ('left:' + typing.left + 'px; top:' + typing.top + 'px; color:' + color)"
                           x-on:input="typing && (typing.value = $event.target.value)" x-effect="if (typing && $el.value !== typing.value) $el.value = typing.value"
                           x-on:keydown.enter.prevent="commitText()" x-on:keydown.escape.stop="typing = null" x-on:blur="commitText()" placeholder="Testo" aria-label="Testo">
                </div>

                <footer class="gest-bc-foot">
                    <button type="button" class="gest-bc-back" x-on:click="close()"><x-filament::icon icon="heroicon-m-arrow-left" class="gest-icon" /> indietro</button>
                    <x-filament::button x-on:click="save()">Salva</x-filament::button>
                </footer>
            </div>
        </div>
    </template>
</section>
