<?php

namespace SzentirasHu\Service\FamousPassage;

use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Enum\PicturePageGroup;
use SzentirasHu\Data\Repository\BookRepository;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\Text\TranslationService;

/**
 * Searches, narrows and pages the public picture pages, and picks the one of the next Sunday or feast.
 */
class PicturePageListService
{
    private const PAGE_SIZE = 12;

    private const DAYS_AHEAD = 14;

    private const GOSPELS = ['MAT', 'MRK', 'LUK', 'JHN'];

    /** @var Collection<string, Book>|null */
    private ?Collection $books = null;

    public function __construct(
        protected PericopePageService $pericopePageService,
        protected UpcomingReadingsService $upcomingReadingsService,
        protected BookRepository $bookRepository,
        protected TranslationService $translationService,
    ) {}

    /**
     * @param  Collection<int, FamousPassage>  $passages
     * @return LengthAwarePaginator<int, covariant array{passage: FamousPassage, picture: Picture|null}>
     */
    public function paginate(Collection $passages, string $search, ?PicturePageGroup $group, int $page): LengthAwarePaginator
    {
        $found = $passages
            ->filter(fn (FamousPassage $passage): bool => ($group === null || $this->belongsTo($passage, $group)) && $this->matches($passage, $search))
            ->values();
        $page = max(1, min($page, (int) ceil($found->count() / self::PAGE_SIZE)));

        return new LengthAwarePaginator(
            $found->forPage($page, self::PAGE_SIZE)
                ->map(fn (FamousPassage $passage): array => ['passage' => $passage, 'picture' => $this->pericopePageService->sharePicture($passage)])
                ->values(),
            $found->count(),
            self::PAGE_SIZE,
            $page,
        );
    }

    /**
     * Only the groups that have a page.
     *
     * @param  Collection<int, FamousPassage>  $passages
     * @return list<PicturePageGroup>
     */
    public function groupsOf(Collection $passages): array
    {
        return array_values(array_filter(
            PicturePageGroup::cases(),
            fn (PicturePageGroup $group): bool => $passages->contains(fn (FamousPassage $passage): bool => $this->belongsTo($passage, $group)),
        ));
    }

    /**
     * The page of the next Sunday or feast, today included, with its day; without one, the first page.
     *
     * @param  Collection<int, FamousPassage>  $passages
     * @return array{passage: FamousPassage, picture: Picture|null, day: string|null}|null
     */
    public function featured(Collection $passages): ?array
    {
        $upcoming = Cache::remember('next-picture-page:'.today()->toDateString(), now()->addHour(), fn (): array => $this->findUpcoming());
        $passage = $passages->firstWhere('slug', $upcoming['slug'] ?? null);
        if ($passage !== null) {
            return ['passage' => $passage, 'picture' => $this->pericopePageService->sharePicture($passage), 'day' => $upcoming['day']];
        }
        $first = $passages->first();

        return $first === null ? null : ['passage' => $first, 'picture' => $this->pericopePageService->sharePicture($first), 'day' => null];
    }

    /**
     * @return array{slug?: string, day?: string}
     */
    private function findUpcoming(): array
    {
        foreach ($this->upcomingReadingsService->feastsAndSundays(CarbonImmutable::today(), self::DAYS_AHEAD) as $day) {
            foreach ($day['readings'] as $reading) {
                if ($reading['passage']?->hasPublicPicturePage()) {
                    return ['slug' => $reading['passage']->slug, 'day' => Str::ucfirst($day['date']->locale('hu')->isoFormat('MMMM D., dddd'))];
                }
            }
        }

        return [];
    }

    private function belongsTo(FamousPassage $passage, PicturePageGroup $group): bool
    {
        $isGospel = in_array($passage->usx_code, self::GOSPELS, true);
        $isOldTestament = (bool) $this->books()->get($passage->usx_code)?->old_testament;

        return match ($group) {
            PicturePageGroup::Feasts => filled($passage->occasion),
            PicturePageGroup::OldTestament => $isOldTestament,
            PicturePageGroup::Gospels => $isGospel,
            PicturePageGroup::NewTestament => ! $isOldTestament && ! $isGospel,
        };
    }

    /**
     * Every word of the search has to begin a word in the names, the place, the occasion or the pictures of the passage.
     * Accents do not matter, and "Mk1,29" finds "Mk 1,29-39" too.
     */
    private function matches(FamousPassage $passage, string $search): bool
    {
        $search = $this->simplify($search);
        if ($search === '') {
            return true;
        }
        $pictures = $passage->scenes->pluck('picture')->filter();
        $text = $this->simplify(implode(' ', [
            $passage->name,
            ...$passage->alternative_names,
            $passage->reference,
            $passage->occasion,
            $this->books()->get($passage->usx_code)?->name,
            ...$pictures->pluck('creator'),
            ...$pictures->pluck('title'),
        ]));

        return str_starts_with($this->simplify(str_replace(' ', '', $passage->reference)), str_replace(' ', '', $search))
            || collect(explode(' ', $search))->every(fn (string $word): bool => preg_match('/(?<![a-z0-9])'.preg_quote($word, '/').'/', $text) === 1);
    }

    private function simplify(string $text): string
    {
        return Str::squish(Str::lower(Str::ascii($text)));
    }

    /**
     * @return Collection<string, Book>
     */
    private function books(): Collection
    {
        return $this->books ??= collect($this->bookRepository->getBooksByTranslation($this->translationService->getDefaultTranslation()->id))->keyBy('usx_code');
    }
}
