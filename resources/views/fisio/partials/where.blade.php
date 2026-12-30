{{-- Practice and home visits --}}
<div class="grid gap-10 sm:grid-cols-2">
    <div>
        <h3 class="text-xl font-bold">{{ __('fisio.where.studio') }}</h3>
        <p class="mt-2">{{ config('gestionale.visit_address') }}</p>
        <p>{{ __('fisio.where.hours') }}</p>
        <p class="mt-3"><a class="fisio-link" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('sites.fisio.map_query')) }}">{{ __('fisio.where.map') }}</a></p>
    </div>
    <div>
        <h3 class="text-xl font-bold">{{ __('fisio.where.home') }}</h3>
        <p class="mt-2">{{ __('fisio.where.home_text') }}</p>
        <p class="mt-3"><a class="fisio-link" href="{{ route('fisio.homeVisits') }}">{{ __('fisio.services.home_link') }}</a></p>
    </div>
</div>
