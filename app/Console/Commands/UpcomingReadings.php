<?php

namespace SzentirasHu\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use SzentirasHu\Service\FamousPassage\UpcomingReadingsService;

/**
 * Shows which readings of the coming Sundays and feasts have a picture page and which still need one.
 */
class UpcomingReadings extends Command
{
    protected $signature = 'szentiras:upcoming-readings
        {--from= : First day (YYYY-MM-DD), today by default}
        {--days=42 : Number of days to look ahead}';

    protected $description = 'List the readings of the coming Sundays and feasts and their picture pages.';

    public function handle(UpcomingReadingsService $upcomingReadingsService): int
    {
        $from = CarbonImmutable::parse($this->option('from') ?? 'today');
        $rows = [];
        foreach ($upcomingReadingsService->feastsAndSundays($from, (int) $this->option('days')) as $day) {
            foreach ($day['readings'] as $reading) {
                $rows[] = [
                    $day['date']->toDateString(),
                    $day['name'],
                    $reading['title'],
                    $reading['reference'],
                    $this->pageState($reading),
                ];
            }
        }
        $this->table(['Nap', 'Ünnep', 'Olvasmány', 'Hely', 'Képes oldal'], $rows);

        return self::SUCCESS;
    }

    /**
     * @param array{passage: \SzentirasHu\Models\FamousPassage|null} $reading
     */
    private function pageState(array $reading): string
    {
        $passage = $reading['passage'];
        if ($passage === null || ! $passage->scenes()->exists()) {
            return 'nincs';
        }

        return $passage->hasPublicPicturePage() ? "nyilvános: {$passage->slug}" : "vázlat: {$passage->slug}";
    }
}
