{{-- "Filtri calendario" side panel of the Calendario (filters in resources/js/gestionale-calendar.js, applied by Calendario::getEvents). --}}
@php
    $canLabels = auth()->user()?->can('viewAny', \App\Models\Label::class);
    $labelsUrl = $canLabels ? \App\Filament\Resources\Labels\LabelResource::getUrl('index', ['da' => 'calendario']) : null;
    $sections = [
        'statuses' => ['Stato evento', collect(\App\Enums\AppointmentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])],
        'types' => ['Tipo evento', collect(\App\Enums\AppointmentType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->getLabel()])],
    ];
@endphp
<aside class="gest-cf" x-show="filtersOpen" x-cloak aria-label="Filtri calendario">
    <header class="gest-cf-head">
        <h3>Filtri calendario</h3>
        <span class="gest-cf-head-actions">
            <button type="button" class="gest-cf-link" x-show="activeFilters" x-on:click="clearFilters()">Cancella filtri</button>
            <button type="button" class="gest-evp-icon-btn" aria-label="Chiudi" x-on:click="toggleFilters()"><x-filament::icon icon="heroicon-m-x-mark" class="gest-icon" /></button>
        </span>
    </header>

    <section class="gest-cf-section">
        <h4>Calendari disponibili</h4>
        <label class="gest-cf-row">
            <span>{{ config('gestionale.calendar_name') }}</span>
            <input type="checkbox" x-model="filters.calendar" x-on:change="applyFilters()">
        </label>
    </section>

    <section class="gest-cf-section">
        <h4>Membri dello staff</h4>
        @forelse ($professionals as $id => $name)
            <label class="gest-cf-row">
                <span>{{ $name }}</span>
                <input type="checkbox" value="{{ $id }}" x-model="filters.professionals" x-on:change="applyFilters()">
            </label>
        @empty
            <p class="gest-cf-empty">Nessun professionista.</p>
        @endforelse
    </section>

    <section class="gest-cf-section">
        <h4>Colore evento</h4>
        <div class="gest-cf-scroll">
            @foreach (\App\Models\Service::COLOR_NAMES as $hex => $name)
                <label class="gest-cf-row">
                    <span><span class="gest-cf-swatch" style="background: {{ $hex }}"></span>{{ $name }}</span>
                    <input type="checkbox" value="{{ $hex }}" x-model="filters.colors" x-on:change="applyFilters()">
                </label>
            @endforeach
        </div>
    </section>

    @if ($canLabels)
        <section class="gest-cf-section">
            <h4>Etichette <a href="{{ $labelsUrl }}" class="gest-cf-link">Gestisci</a></h4>
            @forelse ($calendarLabels as $id => $name)
                <label class="gest-cf-row">
                    <span>{{ $name }}</span>
                    <input type="checkbox" value="{{ $id }}" x-model="filters.labels" x-on:change="applyFilters()">
                </label>
            @empty
                <a href="{{ $labelsUrl }}" class="gest-cf-cta">
                    Migliora l’organizzazione del tuo calendario
                    <x-filament::icon icon="heroicon-o-tag" class="gest-icon" />
                    <span>Crea un’etichetta di tipo Calendario e assegnala agli eventi</span>
                </a>
            @endforelse
        </section>
    @endif

    @foreach ($sections as $key => [$title, $options])
        <section class="gest-cf-section">
            <h4>{{ $title }}</h4>
            @foreach ($options as $value => $label)
                <label class="gest-cf-row">
                    <span>{{ $label }}</span>
                    <input type="checkbox" value="{{ $value }}" x-model="filters.{{ $key }}" x-on:change="applyFilters()">
                </label>
            @endforeach
            @if ($key === 'statuses')
                <p class="gest-cf-empty">Se non ne scegli nessuno, gli annullati non si vedono.</p>
            @endif
        </section>
    @endforeach
</aside>
