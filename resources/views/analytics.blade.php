{{--
    Google Analytics, only after the consent: nothing is requested to Google before "Accept".
    The choice stays in the browser for 6 months, then it is asked again (guidelines of the Garante,
    10 June 2021); the footer has a button to change it. The page is the same for everyone (edge cache).
--}}
@if ($analyticsId = config('services.google_analytics.id'))
    <section id="cookie-banner" hidden role="region" aria-labelledby="cookie-banner-title"
             class="fixed inset-x-0 bottom-0 z-50 border-t border-gray-200 bg-white p-4 shadow-lg sm:p-6">
        <div class="mx-auto flex max-w-5xl flex-col gap-4 md:flex-row md:items-center md:gap-8">
            <div class="flex-1 pr-8 md:pr-0">
                <h2 id="cookie-banner-title" class="text-base font-semibold text-gray-900">{{ __('general.cookies.title') }}</h2>
                <p class="mt-1 text-sm leading-5 text-gray-600">
                    {{ __('general.cookies.text') }}
                    <a href="/posts/privacy-policy" class="underline">Privacy policy</a>
                </p>
            </div>
            <div class="flex gap-3">
                <button type="button" data-cookie-choice="refused" class="flex-1 rounded-md bg-gray-800 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700">{{ __('general.cookies.refuse') }}</button>
                <button type="button" data-cookie-choice="accepted" class="flex-1 rounded-md bg-gray-800 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700">{{ __('general.cookies.accept') }}</button>
            </div>
            <button type="button" data-cookie-choice="refused" aria-label="{{ __('general.cookies.close') }}" class="absolute right-3 top-3 p-1 text-2xl leading-none text-gray-500 hover:text-gray-800">&times;</button>
        </div>
    </section>
    <script>
        (function () {
            var id = @json($analyticsId), key = 'analytics-consent', months = 6;
            var banner = document.getElementById('cookie-banner');

            function saved() {
                try {
                    var value = JSON.parse(localStorage.getItem(key));
                    return value && value.until > Date.now() ? value.choice : null;
                } catch (e) { return null; }
            }

            function load() {
                if (window.gtag) return;
                window.dataLayer = window.dataLayer || [];
                window.gtag = function () { dataLayer.push(arguments); };
                gtag('js', new Date());
                gtag('config', id);
                var script = document.createElement('script');
                script.async = true;
                script.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
                document.head.appendChild(script);
            }

            // Consent withdrawn: stops the measurement and removes the cookies "_ga", "_ga_…".
            function stop() {
                window['ga-disable-' + id] = true;
                document.cookie.split(';').forEach(function (cookie) {
                    var name = cookie.split('=')[0].trim();
                    if (name.indexOf('_ga') !== 0) return;
                    ['', '; domain=' + location.hostname, '; domain=.' + location.hostname.replace(/^www\./, '')].forEach(function (domain) {
                        document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + domain;
                    });
                });
            }

            function choose(choice) {
                var until = new Date();
                until.setMonth(until.getMonth() + months);
                try { localStorage.setItem(key, JSON.stringify({ choice: choice, until: until.getTime() })); } catch (e) {}
                banner.hidden = true;
                if (choice === 'accepted') { window['ga-disable-' + id] = false; load(); } else { stop(); }
            }

            banner.querySelectorAll('[data-cookie-choice]').forEach(function (button) {
                button.addEventListener('click', function () { choose(button.dataset.cookieChoice); });
            });
            document.querySelectorAll('[data-cookie-settings]').forEach(function (button) {
                button.addEventListener('click', function () { banner.hidden = false; banner.querySelector('button').focus(); });
            });

            var choice = saved();
            if (choice === 'accepted') load();
            else if (choice === null) banner.hidden = false;
        })();
    </script>
@endif
