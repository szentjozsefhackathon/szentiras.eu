<?php

namespace SzentirasHu\Service\News;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The latest news of the Hungarian Bible Society, shown next to the RÚF translation.
 *
 * A scheduled command refreshes the stored list every hour. A failed download keeps the previous one.
 */
class BibleSocietyNewsService
{
    private const FEED_URL = 'https://bibliatarsulat.hu/feed/';

    private const MAX_ITEMS = 5;

    private const TIMEOUT_SECONDS = 10;

    private const NEWS_KEY = 'bible_society_news';

    private const DOWNLOAD_ATTEMPT_KEY = 'bible_society_news_attempt';

    private const RETRY_SECONDS = 600;

    /**
     * The stored news. If nothing is stored yet, downloads them, but tries it only once in ten minutes.
     *
     * @return list<array{title: string, url: string, publishedAt: CarbonImmutable}>
     */
    public function latest(): array
    {
        $items = Cache::get(self::NEWS_KEY);
        if ($items === null && Cache::add(self::DOWNLOAD_ATTEMPT_KEY, true, self::RETRY_SECONDS)) {
            $this->refresh();
            $items = Cache::get(self::NEWS_KEY);
        }

        return array_map(
            fn (array $item): array => [...$item, 'publishedAt' => CarbonImmutable::createFromTimestamp($item['publishedAt'])],
            $items ?? []
        );
    }

    /**
     * Downloads and stores the news; false if it did not succeed.
     */
    public function refresh(): bool
    {
        try {
            $items = $this->parse(Http::timeout(self::TIMEOUT_SECONDS)->get(self::FEED_URL)->throw()->body());
        } catch (\Exception $exception) {
            Log::warning("Downloading the Bible Society news failed: {$exception->getMessage()}");

            return false;
        }
        if ($items === []) {
            Log::warning('The Bible Society feed has no readable news.');

            return false;
        }
        Cache::forever(self::NEWS_KEY, $items);

        return true;
    }

    /**
     * @return list<array{title: string, url: string, publishedAt: int}>
     */
    private function parse(string $rss): array
    {
        $xml = @simplexml_load_string($rss);
        if ($xml === false) {
            return [];
        }

        $items = [];
        foreach ($xml->channel->item ?? [] as $item) {
            $url = trim((string) $item->link);
            $publishedAt = strtotime((string) $item->pubDate);
            if ($publishedAt === false || preg_match('#^https?://#i', $url) !== 1) {
                continue;
            }
            $items[] = ['title' => trim((string) $item->title), 'url' => $url, 'publishedAt' => $publishedAt];
            if (count($items) === self::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }
}
