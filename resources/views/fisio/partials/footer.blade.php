<footer class="mt-24 bg-primary-900 text-primary-100">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div>
            <p class="text-lg font-bold text-white">{{ __('fisio.brand') }}</p>
            <p>{{ __('fisio.signature') }}</p>
            <p class="mt-3 text-sm">{{ __('fisio.footer.register') }}</p>
        </div>
        <div>
            <p>{{ config('gestionale.visit_address') }}</p>
            <p class="mt-1">{{ __('fisio.where.hours') }}</p>
            <p class="mt-3"><a href="{{ route('fisio.whatsapp') }}" rel="nofollow" class="text-white underline underline-offset-4">{{ __('fisio.whatsapp') }}</a></p>
        </div>
        <ul class="space-y-2">
            @foreach (['services' => 'services', 'homeVisits' => 'home_visits', 'prices' => 'prices', 'about' => 'about', 'articles' => 'articles', 'contact' => 'contact'] as $route => $key)
                <li><a href="{{ route('fisio.'.$route) }}" class="hover:text-white hover:underline">{{ __('fisio.nav.'.$key) }}</a></li>
            @endforeach
        </ul>
        <ul class="space-y-2">
            @foreach (['it' => 'Italiano', 'en' => 'English'] as $code => $language)
                <li><a href="{{ $localizedUrls[$code] ?? \App\Support\Site::fisioUrl(null, [], $code) }}" hreflang="{{ $code }}" lang="{{ $code }}" @class(['hover:text-white hover:underline', 'font-semibold text-white' => $code === app()->getLocale()])>{{ $language }}</a></li>
            @endforeach
            <li class="mt-4 border-t border-white/20 pt-4"><a href="{{ route('fisio.privacy') }}" class="hover:text-white hover:underline">{{ __('fisio.nav.privacy') }}</a></li>
            <li><a href="{{ \App\Support\Site::mmlUrl(app()->getLocale()) }}" class="hover:text-white hover:underline">{{ __('fisio.footer.other_site') }}</a></li>
        </ul>
    </div>
</footer>
