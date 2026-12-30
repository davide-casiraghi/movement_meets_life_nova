@extends('fisio.layout')

@section('title'){{ __('fisio.about.title') }}@endsection
@section('description'){{ __('fisio.about.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <div class="grid items-start gap-10 md:grid-cols-[20rem_1fr] md:gap-16">
            <img src="{{ asset('images/static_pages/about_me/davide_portratit_web.jpg') }}" width="800" height="800" alt="{{ __('fisio.about.photo_alt') }}" class="w-full max-w-xs rounded-lg">
            <div class="max-w-prose text-lg leading-relaxed">
                <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.about.heading') }}</h1>
                <p class="mt-6 text-xl">{{ __('fisio.about.intro') }}</p>
                <p class="mt-4">{{ __('fisio.about.approach') }}</p>

                <h2 class="mt-12 text-2xl font-bold">{{ __('fisio.about.training_heading') }}</h2>
                <div class="mt-4 [&_.textLink]:font-semibold [&_.textLink]:text-primary-600 [&_.textLink]:underline">{!! __('static_pages.about_me.studies_universities') !!}</div>

                <h2 class="mt-12 text-2xl font-bold">{{ __('fisio.about.other_heading') }}</h2>
                <p class="mt-4">{{ __('fisio.about.other_text') }} <a class="fisio-link" href="{{ \App\Support\Site::mmlUrl(app()->getLocale()) }}">Movement Meets Life</a>.</p>

                <div class="mt-12">@include('fisio.partials.actions')</div>
            </div>
        </div>
    </div>
@endsection
