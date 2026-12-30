@extends('fisio.layout')

@section('title'){{ __('fisio.home_visits.title') }}@endsection
@section('description'){{ __('fisio.home_visits.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <div class="grid gap-12 lg:grid-cols-[1fr_22rem] lg:gap-20">
            <div>
                <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.home_visits.heading') }}</h1>
                <p class="mt-6 max-w-prose text-xl leading-relaxed">{{ __('static_pages.physiotherapy.offers.home_based_physiotherapy_description') }}</p>
                <div class="mt-8">@include('fisio.partials.actions')</div>

                <h2 class="mt-16 text-2xl font-bold">{{ __('fisio.home_visits.invoice_heading') }}</h2>
                <p class="mt-3 max-w-prose leading-relaxed">{!! preg_replace('/^(Sì|Yes)\. /u', '', __('static_pages.physiotherapy.faq_physio.physio_tax_deductible_answer')) !!}</p>
            </div>
            <dl class="divide-y divide-primary-200 self-start rounded-lg bg-primary-50 px-6">
                @foreach ([
                    [__('fisio.home_visits.where'), __('fisio.where.home_text')],
                    [__('fisio.home_visits.duration'), __('fisio.home_visits.duration_value')],
                    [__('fisio.home_visits.price'), __('fisio.home_visits.price_value')],
                    [__('fisio.home_visits.space'), __('fisio.home_visits.space_value')],
                    [__('fisio.facts.hours')[0], __('fisio.where.hours')],
                ] as [$label, $value])
                    <div class="py-5">
                        <dt>{{ $label }}</dt>
                        <dd class="mt-1 text-lg font-bold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
@endsection
