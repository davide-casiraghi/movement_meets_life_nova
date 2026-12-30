@extends('fisio.layout')

@section('title'){{ __('fisio.home.title') }}@endsection
@section('description'){{ __('fisio.meta_description') }}@endsection

@section('structured-data')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'MedicalBusiness',
        'medicalSpecialty' => 'https://schema.org/Physiotherapy',
        'name' => __('fisio.brand'),
        'description' => __('fisio.meta_description'),
        'url' => \App\Support\Site::fisioUrl(),
        'image' => asset('images/static_pages/hp/physiotherapy_color.jpg'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => \Illuminate\Support\Str::before(config('gestionale.visit_address'), ','), 'addressLocality' => 'Torino', 'addressCountry' => 'IT'],
        'openingHoursSpecification' => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '08:00', 'closes' => '19:00'],
        'employee' => ['@type' => 'Person', 'name' => 'Davide Casiraghi', 'jobTitle' => __('fisio.role')],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection

@section('content')
    <div class="bg-primary-50">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 py-12 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-20">
            <div>
                <h1 class="text-4xl leading-[1.1] font-bold sm:text-5xl">{{ __('fisio.home.heading') }}</h1>
                <p class="mt-6 max-w-prose text-xl leading-relaxed">{{ __('fisio.home.intro') }}</p>
                <div class="mt-8">@include('fisio.partials.actions')</div>
            </div>
            <img src="{{ asset('images/static_pages/hp/physiotherapy_color.jpg') }}" width="1000" height="667" alt="{{ __('fisio.home.photo_alt') }}" class="w-full rounded-lg">
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-5 lg:px-8">
        <div class="mt-10">@include('fisio.partials.facts')</div>

        @if ($articles->isNotEmpty())
            <section class="mt-20">
                <h2 class="text-3xl font-bold sm:text-4xl">{{ __('fisio.home.articles_heading') }}</h2>
                <p class="mt-3 mb-10 max-w-prose text-lg">{{ __('fisio.home.articles_intro') }}</p>
                @include('fisio.partials.articles')
                <p class="mt-10"><a class="fisio-link" href="{{ route('fisio.articles') }}">{{ __('fisio.home.all_articles') }}</a></p>
            </section>
        @endif

        <section class="mt-24 grid gap-8 lg:grid-cols-3 lg:gap-16">
            <div>
                <h2 class="text-3xl font-bold sm:text-4xl">{{ __('fisio.home.services_heading') }}</h2>
                <p class="mt-5"><a class="fisio-link" href="{{ route('fisio.services') }}">{{ __('fisio.home.all_services') }}</a></p>
            </div>
            <dl class="divide-y divide-primary-200 lg:col-span-2">
                @foreach (['manual_theraphy', 'exercises', 'massages', 'home_based_physiotherapy'] as $service)
                    <div class="py-6 first:pt-0">
                        <dt class="text-xl font-bold">{{ __('static_pages.physiotherapy.offers.'.$service) }}</dt>
                        <dd class="mt-2 max-w-prose leading-relaxed">{{ \Illuminate\Support\Str::before(__('static_pages.physiotherapy.offers.'.$service.'_description'), '. ') }}.</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="mt-24 grid items-center gap-8 sm:grid-cols-[14rem_1fr] sm:gap-12">
            <img src="{{ asset('images/static_pages/about_me/davide_portratit_web.jpg') }}" width="800" height="800" alt="{{ __('fisio.about.photo_alt') }}" loading="lazy" class="w-48 rounded-lg sm:w-full">
            <div>
                <h2 class="text-3xl font-bold sm:text-4xl">{{ __('fisio.home.about_heading') }}</h2>
                <p class="mt-4 max-w-prose text-lg leading-relaxed">{{ __('fisio.home.about_text') }}</p>
                <p class="mt-4"><a class="fisio-link" href="{{ route('fisio.about') }}">{{ __('fisio.home.about_link') }}</a></p>
            </div>
        </section>

        <section class="mt-24">
            <h2 class="mb-8 text-3xl font-bold sm:text-4xl">{{ __('fisio.where.heading') }}</h2>
            @include('fisio.partials.where')
            <div class="mt-10">@include('fisio.partials.actions')</div>
        </section>
    </div>
@endsection
