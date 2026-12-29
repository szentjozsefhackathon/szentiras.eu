<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SzentirasHu\Service\Reference\BookRef;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRange;

/**
 * @property int $id
 * @property \Illuminate\Support\Carbon $date
 * @property int $mass_number Order of the mass on a day with several masses, from 0
 * @property string|null $celebration_name
 * @property array|null $raw_parts
 * @property array|null $processed_refs
 * @property string $status
 * @property string|null $error_message
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read string $combinedRefString
 * @property-read mixed $combined_ref_string
 * @method static \Database\Factories\Models\DailyReadingFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereCelebrationName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereErrorMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereProcessedRefs($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereRawParts($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyReading whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class DailyReading extends Model
{
    use HasFactory;

    protected static function newFactory(): \Database\Factories\Models\DailyReadingFactory
    {
        return \Database\Factories\Models\DailyReadingFactory::new();
    }

    public const STATUS_PENDING = 'pending';
    public const STATUS_FETCHING = 'fetching';
    public const STATUS_FETCHED = 'fetched';
    public const STATUS_COMMENTARIES_QUEUED = 'commentaries_queued';
    public const STATUS_FAILED = 'failed';

    private const DAYS_WITH_TITLES = 7;

    protected $fillable = [
        'date',
        'mass_number',
        'celebration_name',
        'raw_parts',
        'processed_refs',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'raw_parts' => 'array',
            'processed_refs' => 'array',
        ];
    }

    /**
     * Determine if today's reading is available for display.
     */
    public function isAvailable(): bool
    {
        return in_array($this->status, [
            self::STATUS_FETCHED,
            self::STATUS_COMMENTARIES_QUEUED,
        ]) && !empty($this->processed_refs);
    }

    /**
     * The masses of the day that have readings.
     *
     * @return Collection<int, self>
     */
    public static function availableOn(\DateTimeInterface $date): Collection
    {
        return self::query()
            ->whereDate('date', $date)
            ->orderBy('mass_number')
            ->get()
            ->filter(fn (self $reading): bool => $reading->isAvailable())
            ->values();
    }

    /**
     * The references with the name of the reading ("Evangélium"). The name is null when the stored
     * parts do not belong to the references one by one.
     *
     * @return list<array{title: string|null, reference: string}>
     */
    public function readings(): array
    {
        $references = array_values($this->processed_refs ?? []);
        $parts = array_values($this->raw_parts ?? []);
        $partsMatch = count($parts) === count($references);

        return array_map(fn (string $reference, int $index): array => [
            'title' => $partsMatch && ! empty($parts[$index]['short_title']) ? Str::ucfirst(trim((string) $parts[$index]['short_title'])) : null,
            'reference' => (string) preg_replace('/^(\d?\p{L}+)(?=\d)/u', '$1 ', $reference),
        ], $references, array_keys($references));
    }

    /**
     * The names of the passages in the reference if it is the daily reading of one of the last days.
     * Only the chapters and verses are compared, as the book abbreviations depend on the translation.
     *
     * @return list<string|null>
     */
    public static function titlesFor(CanonicalReference $reference): array
    {
        if (count($reference->bookRefs) < 2) {
            return [];
        }

        $recentReadings = self::query()
            ->whereDate('date', '>', Carbon::today()->subDays(self::DAYS_WITH_TITLES))
            ->whereDate('date', '<=', Carbon::today())
            ->orderByDesc('date')
            ->orderBy('mass_number')
            ->get()
            ->filter(fn (self $reading): bool => count($reading->processed_refs ?? []) === count($reference->bookRefs));

        foreach ($recentReadings as $reading) {
            $readingReference = CanonicalReference::fromString($reading->combinedRefString, $reference->translationId);
            if (self::chaptersAndVerses($readingReference) === self::chaptersAndVerses($reference)) {
                return array_column($reading->readings(), 'title');
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private static function chaptersAndVerses(CanonicalReference $reference): array
    {
        return array_map(
            fn (BookRef $bookRef): string => implode(';', array_map(fn (ChapterRange $range): string => $range->toString(), $bookRef->chapterRanges)),
            $reference->bookRefs,
        );
    }

    /**
     * Get the combined reference string for the reading page URL.
     */
    protected function combinedRefString(): Attribute
    {
        return Attribute::make(
            get: fn () => empty($this->processed_refs) ? '' : implode(';', $this->processed_refs),
        );
    }
}
