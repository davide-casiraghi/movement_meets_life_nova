<?php

namespace App\Listeners;

use App\Support\Site;
use Illuminate\Routing\Events\RouteMatched;

/**
 * On the physiotherapy domain only its own pages exist: without this every page of
 * movementmeetslife.com, the login and the gestionale would answer there too (duplicated contents).
 */
class KeepFisioDomainToItsPages
{
    /** Routes that serve both websites. */
    private const SHARED = ['publicStorage', 'sitemap.xml'];

    public function handle(RouteMatched $event): void
    {
        if (! Site::isFisio()) {
            return;
        }

        $route = $event->route;

        abort_unless(
            $route->getDomain() !== null
                || in_array($route->getName(), self::SHARED, true)
                || str_contains($route->uri(), 'livewire/'),
            404
        );
    }
}
