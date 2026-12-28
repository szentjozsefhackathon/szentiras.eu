<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use SzentirasHu\Service\Cdn\CloudflareCacheService;

class PurgeCdnCache extends Command
{
    /**
     * @var string
     */
    protected $signature = 'cdn:purge
        {--everything : Purge the pictures and the build files too, not only the pages}';

    /**
     * @var string
     */
    protected $description = 'Purge the pages from the Cloudflare CDN cache (run after updating Bible texts).';

    public function handle(CloudflareCacheService $cloudflare): int
    {
        if (! $cloudflare->isConfigured()) {
            $this->warn('Cloudflare is not configured (CLOUDFLARE_ZONE_ID / CLOUDFLARE_API_TOKEN). Skipping purge.');

            return self::SUCCESS;
        }

        if ($this->option('everything') ? $cloudflare->purgeEverything() : $cloudflare->purgePages()) {
            $this->info('Cloudflare cache purged successfully.');

            return self::SUCCESS;
        }

        $this->error('Cloudflare cache purge failed. Check the logs.');

        return self::FAILURE;
    }
}
