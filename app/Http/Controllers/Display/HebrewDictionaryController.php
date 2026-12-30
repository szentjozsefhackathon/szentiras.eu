<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Hebrew\HebrewNormalizer;
use SzentirasHu\Service\Hebrew\HebrewTextService;
use SzentirasHu\Service\Text\TranslationService;

class HebrewDictionaryController extends Controller
{
    private const PAGE_SIZE = 20;

    private const OCCURRENCES_PAGE_SIZE = 50;

    public function index(Request $request): View
    {
        $filter = $this->resolveFilter($request);

        return view('hebrewText.dictionary', [
            'hebrewWords' => $this->paginateHebrewWords($filter),
            'filter' => $filter,
            'teaser' => 'Bibliai héber–magyar szótár online: az Ószövetség héber és arámi szavai magyar jelentéssel, latin átírással és bibliai előfordulásokkal. Magyarul, héberül és átírással is kereshető.',
        ]);
    }

    public function filter(Request $request): View
    {
        $filter = $this->resolveFilter($request);

        return view('hebrewText.dictionaryRows', [
            'hebrewWords' => $this->paginateHebrewWords($filter),
            'filter' => $filter,
        ]);
    }

    /**
     * The entry of a word with all the verses it occurs in.
     */
    public function show(
        HebrewWord $hebrewWord,
        HebrewTextService $hebrewTextService,
        TranslationService $translationService,
    ): View {
        $translation = $translationService->getDefaultTranslation();
        $bookAbbrevs = $hebrewTextService->getBooks()->pluck('abbrev', 'usx_code');
        $hebrewVerses = $hebrewWord->hebrewVerses()
            ->orderBy('hebrew_verses.id')
            ->paginate(self::OCCURRENCES_PAGE_SIZE);

        return view('hebrewText.occurrences', [
            'hebrewWord' => $hebrewWord->load('meanings'),
            'translation' => $translation,
            'hebrewVerses' => $hebrewVerses,
            'occurrences' => $hebrewVerses->getCollection()->map(function (HebrewVerse $hebrewVerse) use ($hebrewWord, $hebrewTextService, $translation, $bookAbbrevs): array {
                $words = $hebrewVerse->annotatedWords();
                $bookAbbrev = $bookAbbrevs[$hebrewVerse->usx_code] ?? $hebrewVerse->usx_code;

                return [
                    'reference' => "{$bookAbbrev} {$hebrewVerse->chapter},{$hebrewVerse->verse}",
                    'words' => $words,
                    'marked' => array_keys(array_column($words, 'strong'), $hebrewWord->strong, true),
                    'translated' => $hebrewTextService->getTranslatedVerse($translation, $hebrewVerse),
                ];
            }),
        ]);
    }

    private function resolveFilter(Request $request): string
    {
        return trim((string) $request->query('q', ''));
    }

    /**
     * @return LengthAwarePaginator<int, HebrewWord>
     */
    private function paginateHebrewWords(string $filter): LengthAwarePaginator
    {
        return HebrewWord::query()
            ->where('verse_count', '>', 0)
            ->when($filter !== '', fn (Builder $query): Builder => $this->applyFilter($query, $filter))
            ->with('meanings')
            ->orderBy('lemma')
            ->orderBy('id')
            ->paginate(self::PAGE_SIZE)
            ->appends(['q' => $filter]);
    }

    /**
     * Matches the beginning of the Hebrew word or of its transliteration, any part of its Hungarian
     * meanings, or its whole Strong number.
     *
     * @param  Builder<HebrewWord>  $query
     * @return Builder<HebrewWord>
     */
    private function applyFilter(Builder $query, string $filter): Builder
    {
        $consonants = HebrewNormalizer::consonants($filter);
        if ($consonants !== '') {
            return $query->where('consonants', 'like', "{$consonants}%");
        }

        return $query->where(function (Builder $query) use ($filter): void {
            $query->where('strong', ltrim(mb_strtolower($filter), 'h'))
                ->orWhereHas('meanings', function (Builder $meanings) use ($filter): void {
                    $meanings->where('meaning', 'ilike', '%'.addcslashes($filter, '%_\\').'%');
                });

            $transliteration = HebrewNormalizer::foldTransliteration($filter);
            if ($transliteration !== '') {
                $query->orWhere('normalized', 'like', "{$transliteration}%");
            }
        });
    }
}
