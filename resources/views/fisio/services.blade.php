@extends('fisio.layout')

@section('title'){{ __('fisio.services.title') }}@endsection
@section('description'){{ __('fisio.services.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.services.heading') }}</h1>
        <p class="mt-6 max-w-prose text-xl leading-relaxed">{{ __('static_pages.physiotherapy.intro.how') }}</p>

        <div class="mt-14 space-y-16">
            @foreach ([
                'manual_theraphy' => 'images/static_pages/physiotherapy/home_based_physiotherapy.jpg',
                'exercises' => 'images/static_pages/physiotherapy/exercise.jpg',
                'massages' => 'images/static_pages/physiotherapy/massage.jpg',
                'home_based_physiotherapy' => null,
            ] as $service => $image)
                <section class="grid items-start gap-6 md:grid-cols-[20rem_1fr] md:gap-12">
                    @if ($image)
                        <img src="{{ asset($image) }}" alt="" loading="lazy" class="aspect-[3/2] w-full rounded-lg object-cover">
                    @endif
                    <div @class(['md:col-start-2' => ! $image])>
                        <h2 class="text-2xl font-bold sm:text-3xl">{{ __('static_pages.physiotherapy.offers.'.$service) }}</h2>
                        <p class="mt-3 max-w-prose text-lg leading-relaxed">{{ __('static_pages.physiotherapy.offers.'.$service.'_description') }}</p>
                        @unless ($image)
                            <p class="mt-4"><a class="fisio-link" href="{{ route('fisio.homeVisits') }}">{{ __('fisio.services.home_link') }}</a></p>
                        @endunless
                    </div>
                </section>
            @endforeach
        </div>

        <div class="mt-16">@include('fisio.partials.facts')</div>
        <div class="mt-10">@include('fisio.partials.actions')</div>
    </div>
@endsection
