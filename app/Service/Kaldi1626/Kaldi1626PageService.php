<?php

namespace SzentirasHu\Service\Kaldi1626;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Imagine\Image\Box;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Service\Imagine\ImagineFacade as Imagine;

/**
 * Finds the page of the printed book where a verse begins, and keeps the photographs of the pages,
 * which are only reduced in size.
 */
class Kaldi1626PageService
{
    private const MAX_WIDTH = 1100;

    private const MAX_HEIGHT = 1800;

    public function hasPages(string $usxCode): bool
    {
        return isset(config('kaldi1626.page_starts')[$usxCode]);
    }

    /**
     * @return list<int>
     */
    public function getPageNumbers(): array
    {
        $numbers = [];
        foreach (config('kaldi1626.page_starts') as $pageStarts) {
            $numbers = [...$numbers, ...array_keys($pageStarts)];
        }

        return array_values(array_unique($numbers));
    }

    /**
     * Groups the verses of a book by the number of the page where they begin.
     *
     * @param  Collection<int, Kaldi1626Verse>  $verses
     * @return array<int, list<Kaldi1626Verse>>
     */
    public function groupByPage(Collection $verses): array
    {
        $pages = [];
        foreach ($verses as $verse) {
            $page = $this->findPage($verse);
            if ($page !== null) {
                $pages[$page][] = $verse;
            }
        }

        return $pages;
    }

    public function store(int $page, string $contents): void
    {
        $image = Imagine::load($contents)->thumbnail(new Box(self::MAX_WIDTH, self::MAX_HEIGHT));
        Storage::put($this->path($page), $image->get('jpg', ['jpeg_quality' => 82]));
    }

    public function get(int $page): ?string
    {
        return Storage::get($this->path($page));
    }

    private function findPage(Kaldi1626Verse $verse): ?int
    {
        $found = null;
        foreach (config('kaldi1626.page_starts')[$verse->usx_code] ?? [] as $page => $start) {
            if ($start > [(int) $verse->chapter, (int) $verse->verse]) {
                break;
            }
            $found = $page;
        }

        return $found;
    }

    private function path(int $page): string
    {
        return "kaldi1626/page-images/{$page}.jpg";
    }
}
