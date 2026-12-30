@extends('fisio.layout')

@section('title'){{ __('fisio.prices.title') }}@endsection
@section('description'){{ __('fisio.prices.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.prices.heading') }}</h1>
        <div class="mt-10">@include('fisio.partials.facts')</div>
        <div class="mt-10">@include('fisio.partials.actions')</div>

        <h2 class="mt-20 text-3xl font-bold">{{ __('fisio.prices.faq_heading') }}</h2>
        <div class="mt-6 max-w-3xl divide-y divide-primary-200 border-y border-primary-200">
            @foreach (['how_much_physio', 'physio_duration', 'physio_timetable', 'physio_tax_deductible', 'physio_at_home_cost_time', 'physio_at_home_space', 'physio_at_home_where'] as $question)
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-baseline justify-between gap-6 py-5 text-lg font-semibold [&::-webkit-details-marker]:hidden">
                        {{ preg_replace('/\s+\?$/u', '?', __('static_pages.physiotherapy.faq_physio.'.$question)) }}
                        <span aria-hidden="true" class="text-2xl leading-none text-primary-600 group-open:rotate-45">+</span>
                    </summary>
                    <p class="max-w-prose pb-6 leading-relaxed">{!! __('static_pages.physiotherapy.faq_physio.'.$question.'_answer') !!}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-8">{{ __('fisio.prices.ask') }} <a class="fisio-link" href="{{ route('fisio.contact') }}">{{ __('fisio.prices.ask_link') }}</a></p>
    </div>
@endsection
