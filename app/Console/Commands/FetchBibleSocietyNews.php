<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use SzentirasHu\Service\News\BibleSocietyNewsService;

class FetchBibleSocietyNews extends Command
{
    protected $signature = 'szentiras:fetch-bible-society-news';

    protected $description = 'Download the latest news of the Hungarian Bible Society shown at the RÚF translation.';

    public function handle(BibleSocietyNewsService $bibleSocietyNewsService): int
    {
        if (! $bibleSocietyNewsService->refresh()) {
            $this->error('The news could not be downloaded, the previous ones are kept.');

            return self::FAILURE;
        }
        $this->info('The news have been refreshed.');

        return self::SUCCESS;
    }
}
