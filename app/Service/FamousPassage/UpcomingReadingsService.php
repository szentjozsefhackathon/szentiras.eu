<?php

namespace SzentirasHu\Service\FamousPassage;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Service\DailyReadingService;

/**
 * The readings of the coming Sundays and feasts, so editors can prepare their picture pages
 * along the liturgical year. The psalm and the antiphons are left out.
 */
class UpcomingReadingsService
{
    private const READING_TITLES = ['olvasmány', 'szentlecke', 'evangélium'];

    /** Celebrations up to this level are Sundays, solemnities and feasts; weekdays are above it. */
    private const LOWEST_FEAST_LEVEL = 7;

    private const POOL_SIZE = 10;

    public function __construct(
        protected DailyReadingService $dailyReadingService,
        protected PericopePageService $pericopePageService,
    ) {}

    /**
     * @return list<array{
     *     date: CarbonImmutable,
     *     name: string,
     *     readings: list<array{title: string, reference: string, teaser: string|null, passage: FamousPassage|null}>,
     * }>
     */
    public function feastsAndSundays(CarbonImmutable $from, int $days): array
    {
        $upcoming = [];
        foreach ($this->fetch($from, $days) as $date => $celebrations) {
            $celebration = $this->mainCelebration($celebrations);
            if ($celebration === null || (int) ($celebration['level'] ?? PHP_INT_MAX) > self::LOWEST_FEAST_LEVEL) {
                continue;
            }
            $upcoming[] = [
                'date' => CarbonImmutable::parse($date),
                'name' => (string) ($celebration['name'] ?? ''),
                'readings' => $this->readings($celebration['parts'] ?? []),
            ];
        }

        return $upcoming;
    }

    /**
     * @param array<int, array<string, mixed>> $celebrations
     * @return array<string, mixed>|null
     */
    private function mainCelebration(array $celebrations): ?array
    {
        foreach ($celebrations as $celebration) {
            if ((int) ($celebration['celebrationKey'] ?? -1) === 0) {
                return $celebration;
            }
        }

        return $celebrations[0] ?? null;
    }

    /**
     * Longer and shorter forms of a reading are listed separately, because each can have a page.
     *
     * @param array<int, mixed> $parts
     * @return list<array{title: string, reference: string, teaser: string|null, passage: FamousPassage|null}>
     */
    private function readings(array $parts): array
    {
        $readings = [];
        foreach ($parts as $part) {
            foreach (isset($part[0]) ? $part : [$part] as $variant) {
                $title = mb_strtolower(trim((string) ($variant['short_title'] ?? '')));
                $reference = empty($variant['ref']) ? null
                    : $this->dailyReadingService->convertRef($this->dailyReadingService->cleanRef((string) $variant['ref']));
                if ($reference === null || ! in_array($title, self::READING_TITLES, true)) {
                    continue;
                }
                $reference = (string) preg_replace('/^(\d?\p{L}+)(?=\d)/u', '$1 ', $reference);
                $readings[$reference] ??= [
                    'title' => $title,
                    'reference' => $reference,
                    'teaser' => $variant['teaser'] ?? null,
                    'passage' => $this->pericopePageService->findByReference($reference, onlyPublic: false),
                ];
            }
        }

        return array_values($readings);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>> celebrations by date
     */
    private function fetch(CarbonImmutable $from, int $days): array
    {
        $celebrations = [];
        $missing = [];
        for ($day = 0; $day < $days; $day++) {
            $date = $from->addDays($day)->toDateString();
            $celebrations[$date] = Cache::get($this->cacheKey($date));
            if ($celebrations[$date] === null) {
                $missing[] = $date;
            }
        }

        foreach (array_chunk($missing, self::POOL_SIZE) as $dates) {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (string $date) => $pool->as($date)->timeout(15)->get(DailyReadingService::API_BASE_URL.$date.'.json'),
                $dates,
            ));
            foreach ($dates as $date) {
                $response = $responses[$date] ?? null;
                if (! $response instanceof Response || ! $response->successful()) {
                    Log::warning("Failed to fetch the readings of {$date}.");

                    continue;
                }
                $celebrations[$date] = (array) $response->json('celebration', []);
                Cache::put($this->cacheKey($date), $celebrations[$date], now()->addDay());
            }
        }

        return array_filter($celebrations);
    }

    private function cacheKey(string $date): string
    {
        return "upcoming-readings:{$date}";
    }
}
