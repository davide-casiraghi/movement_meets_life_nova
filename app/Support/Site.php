<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/** The two public websites of the app (config/sites.php). */
class Site
{
    public const MML = 'mml';

    public const FISIO = 'fisio';

    /** For the services of the price list: offered on both websites. */
    public const BOTH = 'both';

    /** Names shown in the backend and in the gestionale. */
    public const NAMES = [
        self::MML => 'Movement Meets Life',
        self::FISIO => 'Il tuo fisio',
    ];

    public static function fisioDomain(): ?string
    {
        return config('sites.fisio.domain') ?: null;
    }

    /** The physiotherapy website is online: its contents have left movementmeetslife.com. */
    public static function launched(): bool
    {
        return self::fisioDomain() !== null && config('sites.fisio.launched');
    }

    /** The website of the current request. */
    public static function current(): string
    {
        return self::fisioDomain() !== null && request()->getHost() === self::fisioDomain() ? self::FISIO : self::MML;
    }

    public static function isFisio(): bool
    {
        return self::current() === self::FISIO;
    }

    /**
     * Address of a page of the physiotherapy website, in a language.
     *
     * @param  string|null  $key  key of resources/lang/<locale>/routes.php; null for the home
     * @param  array<string, string>  $parameters
     */
    public static function fisioUrl(?string $key = null, array $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = $key === null ? '' : '/'.Lang::get('routes.'.$key, [], $locale);

        foreach ($parameters as $name => $value) {
            $path = str_replace('{'.$name.'}', $value, $path);
        }

        $port = request()->getPort();

        return request()->getScheme().'://'.self::fisioDomain()
            .(in_array($port, [80, 443, null], true) ? '' : ':'.$port)
            .'/'.$locale.$path;
    }

    /** Address on movementmeetslife.com, also from a request to the other website. */
    public static function mmlUrl(string $path = ''): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
