<?php

namespace App\Console\Commands;

use App\Support\Site;
use App\Support\SitemapBuilder;
use Illuminate\Console\Command;

/** Builds the sitemap again (served at /sitemap.xml, see App\Support\SitemapBuilder). */
class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Generate the sitemap';

    public function handle(SitemapBuilder $builder): int
    {
        $builder->refresh();
        if (Site::launched()) {
            $builder->refreshFisio();
        }
        $this->components->info('Sitemap aggiornata.');

        return self::SUCCESS;
    }
}
