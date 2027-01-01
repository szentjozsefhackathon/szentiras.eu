<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Service\Kaldi1626\Kaldi1626PageService;

class ImportKaldi1626Pages extends Command
{
    private const DIRECTORY = 'kaldi1626/pages';

    /**
     * @var string
     */
    protected $signature = 'szentiras:import-kaldi-1626-pages
        {--disk=local : Disk that holds the photographs as kaldi1626/pages/901.jpg}';

    /**
     * @var string
     */
    protected $description = 'Stores the photographs of the pages of the Káldi Bible of 1626. It can be repeated.';

    public function handle(Kaldi1626PageService $pageService): int
    {
        $disk = Storage::disk($this->option('disk'));
        $pages = $pageService->getPageNumbers();
        $missing = array_filter($pages, static fn (int $page): bool => ! $disk->exists(self::DIRECTORY."/{$page}.jpg"));
        if ($missing !== []) {
            $this->error('Missing photographs: '.implode(', ', $missing));

            return self::FAILURE;
        }

        foreach ($pages as $page) {
            $pageService->store($page, (string) $disk->get(self::DIRECTORY."/{$page}.jpg"));
        }
        $this->info(count($pages).' pages are stored.');

        return self::SUCCESS;
    }
}
