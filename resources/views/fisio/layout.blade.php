{{-- Layout of the physiotherapy website, iltuofisio.it. Each page sets "title" and "description". --}}
@php
    $locales = array_keys(LaravelLocalization::getSupportedLocales());
    // Pages whose address changes with the language (the articles) pass $localizedUrls.
    $localizedUrls ??= collect($locales)->mapWithKeys(fn ($code) => [$code => LaravelLocalization::getLocalizedURL($code, url()->current(), [], true)])->all();
    $canonical = $localizedUrls[app()->getLocale()] ?? url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ __('fisio.brand') }}</title>
    <meta name="description" content="@yield('description')">
    <meta name="theme-color" content="#0a6c9a">
    @unless (\App\Support\Site::launched())
        {{-- Preview: FISIO_LAUNCHED (config/sites.php) --}}
        <meta name="robots" content="noindex, nofollow">
    @endunless
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($localizedUrls as $code => $localizedUrl)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $localizedUrl }}">
    @endforeach
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-social-meta
        :title="trim($__env->yieldContent('title'))"
        :description="trim($__env->yieldContent('description'))"
        :image="trim($__env->yieldContent('social-image')) ?: asset('images/static_pages/hp/physiotherapy_color.jpg')"
    />
    @vite(['resources/css/app.css', 'resources/css/fisio.css', 'resources/js/app.js'])
    @livewireStyles
    @yield('structured-data')
</head>
<body class="fisio antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">{{ __('fisio.skip') }}</a>

    @include('fisio.partials.header')

    <main id="main">
        @yield('content')
    </main>

    @include('fisio.partials.footer')

    @livewireScripts
</body>
</html>
