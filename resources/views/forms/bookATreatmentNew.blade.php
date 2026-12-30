@extends('layouts.app')

@section('title')@lang('static_pages.footer.book_a_treatment')@endsection
@php($suffix = \App\Support\Site::launched() ? '_mml' : '')
@section('description'){{ __('static_pages.book_a_treatment.meta_description'.$suffix) }}@endsection

@section('content')

        <div class="text-center mt-5 px-4 md:px-0">
            <h2 class="text-3xl leading-9 tracking-tight font-extrabold text-gray-900 sm:text-4xl sm:leading-10">
                @lang('static_pages.book_a_treatment.title')
            </h2>
            <p class="mt-3 max-w-2xl mx-auto text-xl leading-7 text-gray-500 sm:mt-4">
                @lang('static_pages.book_a_treatment.call_to_action_long'.$suffix)
            </p>
        </div>

        {{-- Online booking with the free hours of the gestionale calendar --}}
        @livewire('book-treatment')

@endsection
