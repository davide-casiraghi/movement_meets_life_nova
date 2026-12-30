<?php

namespace App\Support;

use App\Services\EventService;
use App\Services\PostCategoryService;
use App\Services\PostService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * The sitemap of the website, served at /sitemap.xml by the app (not a file in public/: on
 * Laravel Cloud the disk of the server is emptied at every deploy). Kept in the cache for a day
 * and built again when missing; "sitemap:generate" (daily, and "Update sitemap" in the backend)
 * builds it right away.
 */
class SitemapBuilder
{
    public const CACHE_KEY = 'sitemap.xml';

    public const CACHE_UPDATED_AT = 'sitemap.updated_at';

    /** The sitemap of the physiotherapy website. */
    public const FISIO_CACHE_KEY = 'sitemap.fisio.xml';

    private const TTL_SECONDS = 86400;

    public function __construct(
        private EventService $eventService,
        private PostService $postService,
        private PostCategoryService $postCategoryService,
    ) {}

    /** The XML of the sitemap, from the cache (built when missing). */
    public function xml(): string
    {
        $xml = Cache::get(self::CACHE_KEY);

        return is_string($xml) && $xml !== '' ? $xml : $this->refresh();
    }

    /** Builds the sitemap again and keeps it in the cache. */
    public function refresh(): string
    {
        $xml = $this->build()->render();

        Cache::put(self::CACHE_KEY, $xml, self::TTL_SECONDS);
        Cache::put(self::CACHE_UPDATED_AT, now()->timestamp, self::TTL_SECONDS);

        return $xml;
    }

    /** The XML of the sitemap of the physiotherapy website. */
    public function fisioXml(): string
    {
        $xml = Cache::get(self::FISIO_CACHE_KEY);

        return is_string($xml) && $xml !== '' ? $xml : $this->refreshFisio();
    }

    /** Builds the sitemap of the physiotherapy website again and keeps it in the cache. */
    public function refreshFisio(): string
    {
        $xml = $this->buildFisio()->render();

        Cache::put(self::FISIO_CACHE_KEY, $xml, self::TTL_SECONDS);

        return $xml;
    }

    private function buildFisio(): Sitemap
    {
        $sitemap = Sitemap::create();
        $locales = array_keys(LaravelLocalization::getSupportedLocales());
        $pages = [null, 'fisio-services', 'fisio-home-visits', 'fisio-prices', 'fisio-about', 'fisio-articles', 'fisio-contact', 'fisio-booking'];

        foreach ($pages as $page) {
            $urls = [];
            foreach ($locales as $locale) {
                $urls[$locale] = Site::fisioUrl($page, [], $locale);
            }
            $this->addAlternateUrls($sitemap, $urls);
        }

        foreach ($this->blogPosts(Site::FISIO) as $post) {
            $this->addAlternateUrls($sitemap, $this->postService->getLocalizedUrls($post));
        }

        return $sitemap;
    }

    /** Published posts of the blog, of one website or (null) of both. */
    private function blogPosts(?string $site): iterable
    {
        return $this->postService->getPosts(null, [
            'status' => 'published',
            'categoryId' => $this->postCategoryService->getIdByCategoryName('blog'),
            'site' => $site,
        ]);
    }

    /** When the sitemap in the cache was built, or null. */
    public function updatedAt(): ?Carbon
    {
        $timestamp = Cache::get(self::CACHE_UPDATED_AT);

        return is_int($timestamp) ? Carbon::createFromTimestamp($timestamp) : null;
    }

    private function build(): Sitemap
    {
        $sitemap = Sitemap::create();

        $pages = [
            '/learn-more-ilan-lev-method',
            '/contact-improvisation',
            '/contact',
        ];

        foreach ($pages as $page) {
            $this->addLocalizedUrl($sitemap, $page);
        }

        // Pages with a translated URL (see resources/lang/*/routes.php)
        $this->addTranslatedRouteUrl($sitemap, 'routes.book-a-treatment');
        $this->addTranslatedRouteUrl($sitemap, 'routes.blog');
        if (! Site::launched()) {
            $this->addTranslatedRouteUrl($sitemap, 'routes.physiotherapy');
        }
        $this->addTranslatedRouteUrl($sitemap, 'routes.about-me');
        $this->addTranslatedRouteUrl($sitemap, 'routes.treatments-ilan-lev-method');

        // BLOG POSTS (published posts of the blog category)
        foreach ($this->blogPosts(Site::launched() ? Site::MML : null) as $post) {
            // Each language has its own translated slug
            $this->addAlternateUrls($sitemap, $this->postService->getLocalizedUrls($post));
        }

        // EVENTS
        $events = $this->eventService->getEvents(null, [
            'startDate' => Carbon::today()->format('d/m/Y'),
            'is_published' => true,
        ]);
        foreach ($events as $event) {
            $this->addTranslatedRouteUrl($sitemap, 'routes.event', ['event' => $event->slug]);
        }

        return $sitemap;
    }

    /**
     * Add a page once per supported language, each entry listing all the
     * language versions as hreflang alternates (itself included).
     *
     * @param  Sitemap  $sitemap
     * @param  string  $path
     */
    private function addLocalizedUrl(Sitemap $sitemap, string $path): void
    {
        $localizedUrls = [];
        foreach (array_keys(LaravelLocalization::getSupportedLocales()) as $locale) {
            $localizedUrls[$locale] = LaravelLocalization::getLocalizedURL($locale, url($path), [], true);
        }

        $this->addAlternateUrls($sitemap, $localizedUrls);
    }

    /**
     * Add one entry per language version of a page, each listing all the
     * language versions as hreflang alternates (itself included).
     *
     * @param  Sitemap  $sitemap
     * @param  array<string, string>  $localizedUrls  URLs keyed by locale
     */
    private function addAlternateUrls(Sitemap $sitemap, array $localizedUrls): void
    {
        foreach ($localizedUrls as $url) {
            $tag = Url::create($url);
            foreach ($localizedUrls as $alternateLocale => $alternateUrl) {
                $tag->addAlternate($alternateUrl, $alternateLocale);
            }
            $sitemap->add($tag);
        }
    }

    /**
     * Add a page whose URL is translated per language (see resources/lang/<locale>/routes.php).
     *
     * @param  Sitemap  $sitemap
     * @param  string  $translationKey
     * @param  array<string, string>  $attributes  route parameters, e.g. ['event' => 'slug']
     */
    private function addTranslatedRouteUrl(Sitemap $sitemap, string $translationKey, array $attributes = []): void
    {
        $localizedUrls = [];
        foreach (array_keys(LaravelLocalization::getSupportedLocales()) as $locale) {
            $url = LaravelLocalization::getURLFromRouteNameTranslated($locale, $translationKey, $attributes, true);
            if ($url !== false) {
                $localizedUrls[$locale] = $url;
            }
        }

        $this->addAlternateUrls($sitemap, $localizedUrls);
    }
}
