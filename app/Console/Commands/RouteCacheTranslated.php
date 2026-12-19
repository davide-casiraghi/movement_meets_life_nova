<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * "php artisan route:cache" (also run by "php artisan optimize"): the site has the routes
 * in two languages (/it, /en), which Laravel's own cache does not know, so every page gave
 * 404. Here it makes the cache of mcamara/laravel-localization (route:trans:cache) instead.
 */
class RouteCacheTranslated extends Command
{
    protected $signature = 'route:cache';

    protected $description = 'Mette in cache le rotte nelle due lingue (come route:trans:cache)';

    public function handle(): int
    {
        $this->components->info('Rotte in due lingue: uso route:trans:cache.');

        return $this->call('route:trans:cache');
    }
}
