@extends('fisio.layout')

@php($image = $post->getFirstMedia('introimage'))

@section('title'){{ $post->title }}@endsection
@section('description'){{ strip_tags((string) $post->intro_text) }}@endsection
@if ($image)
    @section('social-image'){{ $image->hasGeneratedConversion('facebook') ? $image->getUrl('facebook') : $image->getUrl() }}@endsection
@endif

@section('structured-data')
    {!! $post->toJsonLdScript() !!}
@endsection

@section('content')
    <article class="mx-auto max-w-3xl px-5 pt-12 lg:px-8">
        <a class="fisio-link" href="{{ route('fisio.articles') }}">{{ __('fisio.articles.back') }}</a>
        <h1 class="mt-6 text-4xl leading-tight font-bold sm:text-5xl">{{ $post->title }}</h1>
        <p class="mt-6 text-xl leading-relaxed">{!! $post->intro_text !!}</p>
        <p class="mt-6 text-primary-800">
            {{ __('fisio.signature') }}<br>
            <time datetime="{{ $post->created_at->format('Y-m-d') }}">{{ $post->created_at->translatedFormat(app()->getLocale() === 'en' ? 'F j, Y' : 'j F Y') }}</time>,
            @lang('post.reading_time', ['minutes' => $post->readingTime('minutes')])
        </p>
        @if ($image)
            <img src="{{ $image->getUrl() }}" alt="{{ $post->introimage_alt }}" class="mt-8 w-full rounded-lg">
        @endif

        {{-- "content easyRead": the styles of the editor's text (resources/css/contents.css) --}}
        <div class="content">
            <div class="easyRead mt-10 flow-root text-xl leading-9">{!! $body !!}</div>
        </div>

        <div class="mt-14 rounded-lg bg-primary-50 p-8">
            <h2 class="text-2xl font-bold">{{ __('fisio.articles.cta_heading') }}</h2>
            <p class="mt-2 mb-6 text-lg">{{ __('fisio.articles.cta_text') }}</p>
            @include('fisio.partials.actions')
        </div>

        <div class="mt-14">
            @include('partials.messages')
            @include('partials.comments.list')
            @include('partials.comments.form')
        </div>
    </article>
@endsection
