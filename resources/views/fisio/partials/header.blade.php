@php($items = ['services' => 'services', 'homeVisits' => 'home_visits', 'about' => 'about', 'articles' => 'articles', 'contact' => 'contact'])
<header class="border-b border-primary-100 bg-white" x-data="{ open: false }" @keydown.escape="open = false">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-5 py-4 lg:px-8">
        <a href="{{ route('fisio.home') }}" class="shrink-0">
            @if (config('sites.fisio.logo'))
                <img src="{{ asset(config('sites.fisio.logo')) }}" alt="{{ __('fisio.brand') }}, {{ __('fisio.signature') }}" class="h-12 w-auto">
            @else
                <span class="block text-xl leading-tight font-bold tracking-tight text-primary-700">{{ __('fisio.brand') }}</span>
                <span class="block text-sm leading-tight">{{ __('fisio.signature') }}</span>
            @endif
        </a>

        <nav class="hidden items-center gap-6 lg:flex" aria-label="{{ __('fisio.menu_label') }}">
            @foreach ($items as $route => $key)
                <a href="{{ route('fisio.'.$route) }}" @class(['whitespace-nowrap hover:text-primary-600', 'font-semibold text-primary-700' => request()->routeIs('fisio.'.$route)]) @if (request()->routeIs('fisio.'.$route)) aria-current="page" @endif>{{ __('fisio.nav.'.$key) }}</a>
            @endforeach
            <a href="{{ route('fisio.booking') }}" class="fisio-button">{{ __('fisio.book') }}</a>
        </nav>

        <button type="button" class="rounded-lg border border-primary-200 px-4 py-2 font-semibold text-primary-700 lg:hidden" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="false" aria-controls="mobile-menu">
            {{ __('fisio.menu_label') }}
        </button>
    </div>

    <nav id="mobile-menu" class="border-t border-primary-100 px-5 pb-6 lg:hidden" x-show="open" style="display: none" aria-label="{{ __('fisio.menu_label') }}">
        @foreach ($items as $route => $key)
            <a href="{{ route('fisio.'.$route) }}" class="block border-b border-primary-100 py-3 text-lg">{{ __('fisio.nav.'.$key) }}</a>
        @endforeach
        <a href="{{ route('fisio.booking') }}" class="fisio-button mt-5 w-full">{{ __('fisio.book') }}</a>
    </nav>
</header>
