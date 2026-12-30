@extends('fisio.layout')

@section('title'){{ __('fisio.articles.title') }}@endsection
@section('description'){{ __('fisio.articles.meta_description') }}@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-5 pt-14 lg:px-8">
        <h1 class="mb-12 text-4xl font-bold sm:text-5xl">{{ __('fisio.articles.heading') }}</h1>
        @if ($articles->isEmpty())
            <p class="text-lg">{{ __('fisio.articles.empty') }}</p>
        @else
            @include('fisio.partials.articles')
        @endif
    </div>
@endsection
