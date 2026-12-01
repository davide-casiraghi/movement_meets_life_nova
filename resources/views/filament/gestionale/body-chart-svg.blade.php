{{-- The drawing of a body chart (lines and texts) over the body outline, as SVG. --}}
@php($w = \App\Models\BodyChart::WIDTH)
@php($h = \App\Models\BodyChart::HEIGHT)
<svg viewBox="0 0 {{ $w }} {{ $h }}" class="{{ $class ?? 'gest-bc-svg' }}" role="img" aria-label="Body chart">
    @if ($image)
        <image href="{{ $image }}" x="0" y="0" width="{{ $w }}" height="{{ $h }}" preserveAspectRatio="xMidYMid meet" />
    @endif
    @foreach ($elements as $element)
        @if ($element['type'] === 'path')
            <polyline points="{{ collect($element['points'])->map(fn ($p) => $p[0].','.$p[1])->implode(' ') }}" fill="none" stroke="{{ $element['color'] }}" stroke-width="{{ $element['width'] }}" stroke-opacity="{{ $element['opacity'] }}" stroke-linecap="round" stroke-linejoin="round" />
        @else
            <text x="{{ $element['x'] }}" y="{{ $element['y'] }}" fill="{{ $element['color'] }}" fill-opacity="{{ $element['opacity'] }}" font-size="{{ $element['size'] }}" font-family="Georgia, serif">{{ $element['text'] }}</text>
        @endif
    @endforeach
</svg>
