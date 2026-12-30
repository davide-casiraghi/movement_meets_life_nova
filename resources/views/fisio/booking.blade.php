@extends('fisio.layout')

@section('title'){{ __('fisio.booking.title') }}@endsection
@section('description'){{ __('fisio.booking.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 text-center lg:px-8">
        <h1 class="text-4xl font-bold sm:text-5xl">{{ __('fisio.booking.heading') }}</h1>
        <p class="mx-auto mt-5 max-w-prose text-lg leading-relaxed">{{ __('fisio.booking.intro') }}</p>
    </div>
    {{-- The same calendar of movementmeetslife.com, with the services of this website --}}
    @livewire('book-treatment')
@endsection
