@extends('fisio.layout')

@section('title'){{ __('fisio.privacy.title') }}@endsection
@section('description'){{ __('fisio.privacy.meta_description') }}@endsection

@php
    // The controller is the practice of Gestionale > Impostazioni > Dati studio (tax address, not the one of the visits).
    $values = [
        ':name' => 'Davide Casiraghi',
        ':address' => trim($studio['street'].', '.$studio['postal_code'].' '.$studio['city'].' ('.$studio['province'].')'),
        ':contact' => $studio['email'] ?: __('fisio.privacy.contact_page'),
    ];
@endphp

@section('content')
    <div class="mx-auto max-w-3xl px-5 pt-14 lg:px-8">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.privacy.title') }}</h1>
        @foreach (__('fisio.privacy.sections') as [$heading, $paragraphs])
            <section class="mt-10">
                <h2 class="text-2xl font-bold">{{ $heading }}</h2>
                @foreach ($paragraphs as $paragraph)
                    <p class="mt-3 max-w-prose text-lg leading-relaxed">{{ strtr($paragraph, $values) }}</p>
                @endforeach
            </section>
        @endforeach
        <p class="mt-10"><a class="fisio-link" href="{{ route('fisio.contact') }}">{{ __('fisio.nav.contact') }}</a></p>
    </div>
@endsection
