
@extends('layouts.app')

@php($launched = \App\Support\Site::launched())
@section('title'){{ __($launched ? 'general.home_title_mml' : 'general.home_title') }}@endsection
@if($launched)
@section('description'){{ __('general.website_description_mml') }}@endsection
@endif

@section('jumbotron')
    {{--@include('partials.pages.home.video_embed')--}}
    {{--@include('partials.pages.home.jumboIntro')--}}
@endsection

@section('fb-tags')
    <x-social-meta
            :title="__($launched ? 'general.home_title_mml' : 'general.home_title').' - '.__('general.website_name')"
            :description="__($launched ? 'general.website_description_mml' : 'general.website_description')"
            :image="asset('images/static_pages/hp-intro-image.jpg')"
    />
    <meta property="fb:app_id" content="188241685231123" />
@endsection

@section('content')
    
    @if(\App\Support\Site::launched())
        @include('partials.pages.home.contact_improvisation')

        @include('partials.pages.home.ilm')

        @include('partials.pages.home.fisio_link')
    @else
        @include('partials.pages.home.physiotherapy')

        @include('partials.pages.home.contact_improvisation')

        @include('partials.pages.home.ilm')
    @endif

    {{--@include('partials.blocks.imageCallToAction', [
            'title' => 'Contact Improvisation',
            'body' => 'Contact Improvisation dance is liberating, creative and fun. It’s about exploring movement, balance, weight, physical contact and communication, involving two or more persons at the time.',
            'button_text' => 'More about CI',
            'button_url' => route('staticPages.contactImprovisation'),
            'image_url' => asset('storage/static_pages/SlovakiaZlinaWorkshop.jpg'),
            'image_alignment' => 'left',
            'extraClasses' => 'mt-5 md:mt-14 px-6 md:px-0',
    ])--}}

    {{--@include('partials.pages.home.blog.block')--}}

    {{-- nascosto perchè erano tutti testimonial ILM, raccogliere testimoni di fisioterapia. --}}
    {{--@include('partials.pages.home.testimonials.static.block')--}}

    {{--@include('partials.quote_of_the_day')--}}

@endsection
