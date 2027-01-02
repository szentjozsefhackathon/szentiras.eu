<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Data\UsxCodes;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Hebrew\HebrewMorphologyService;
use SzentirasHu\Service\Hebrew\HebrewNormalizer;
use SzentirasHu\Service\Hebrew\HebrewTextService;
use SzentirasHu\Service\Hebrew\HebrewVerseAnalysisService;
use SzentirasHu\Service\Hebrew\HebrewVersification;
use SzentirasHu\Service\Reference\BookRef;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRange;
use SzentirasHu\Service\Reference\ParsingException;
use SzentirasHu\Service\Text\OriginalTextLandingService;
use SzentirasHu\Service\Text\TranslationLinkService;
use SzentirasHu\Service\Text\TranslationService;

class HebrewTextController extends Controller
{
    public function __construct(
        protected HebrewTextService $hebrewTextService,
        protected HebrewMorphologyService $morphologyService,
        protected HebrewVersification $versification,
        protected TranslationRepository $translationRepository,
        protected TranslationService $translationService,
        protected TranslationLinkService $translationLinkService,
        protected HebrewVerseAnalysisService $verseAnalysisService,
        protected OriginalTextLandingService $landingService,
    ) {}

    public function show(Request $request, ?string $reference = null): View
    {
        $books = $this->hebrewTextService->getBooks();
        abort_unless(HebrewVerse::query()->exists(), 404);

        if ($reference === null) {
            return view('hebrewText.landing', [
                'books' => $books,
                'knownPassages' => $this->landingService->knownPassages($books, config('hebrew.known_passages'), $this->plainVerse(...)),
                'firstVerse' => HebrewVerse::query()->where(['usx_code' => 'GEN', 'chapter' => 1, 'verse' => 1])->first(),
                'openingTranslation' => $this->landingService->firstVerseTranslation('GEN'),
                'teaser' => 'A héber Biblia (Tanakh) teljes szövege online: kattints bármelyik szóra, és megjelenik a magyar jelentése és nyelvtani elemzése. Párhuzamosan olvasható magyar fordításokkal.',
            ]);
        }

        $bookRef = $this->parseReference($reference);
        /** @var Book|null $book */
        $book = $books->firstWhere('usx_code', UsxCodes::getUsxFromBookAbbrevAndTranslation($bookRef->bookId ?? $reference));
        abort_if($book === null, 404);

        $chapters = $this->hebrewTextService->getChapters($book->usx_code);
        $requestedChapter = $bookRef?->chapterRanges[0]?->chapterRef->chapterId ?? $chapters->first();
        $position = $chapters->search((int) $requestedChapter);
        abort_if($position === false, 404);
        $currentChapter = $chapters[$position];

        $hebrewVerses = HebrewVerse::query()
            ->where('usx_code', $book->usx_code)
            ->where('chapter', $currentChapter)
            ->orderBy('verse')
            ->get();

        $compareTranslations = $this->translationRepository->getAll()
            ->filter(fn (Translation $translation): bool => $this->versification->supports($translation->abbrev));
        $compareTranslation = $compareTranslations->firstWhere('abbrev', $request->query('compare'));

        [$firstPoeticChapter, $lastPoeticChapter] = config('hebrew.poetic_chapters')[$book->usx_code] ?? [0, 0];

        $heading = $book->usx_code === 'PSA'
            ? "{$currentChapter}. zsoltár héberül"
            : "{$book->name} {$currentChapter}. fejezet héberül";

        return view('hebrewText.chapter', [
            'heading' => $heading,
            'isPoetic' => $currentChapter >= $firstPoeticChapter && $currentChapter <= $lastPoeticChapter,
            'analysedVerses' => array_keys($this->verseAnalysisService->forChapter($book->usx_code, $currentChapter, $hebrewVerses)),
            'books' => $books,
            'book' => $book,
            'chapters' => $chapters,
            'currentChapter' => $currentChapter,
            'previousChapter' => $chapters->get($position - 1),
            'nextChapter' => $chapters->get($position + 1),
            'hebrewVerses' => $hebrewVerses,
            'highlightedGepis' => $this->highlightedGepis($hebrewVerses, $bookRef),
            'translationLinks' => $this->translationLinkService->getLinksFromHebrew($book, $currentChapter, $bookRef, $this->translationRepository->getAllOrderedByDenom()),
            'compareTranslations' => $compareTranslations,
            'compareTranslation' => $compareTranslation,
            'translatedVerses' => $compareTranslation === null
                ? []
                : $this->hebrewTextService->getTranslatedChapter($compareTranslation, $book->usx_code, $currentChapter),
            'teaser' => "{$heading}: az eredeti szöveg a héber Bibliából, minden szó magyar jelentésével és nyelvtani elemzésével. Magyar fordítással párhuzamosan is olvasható.",
        ]);
    }

    /**
     * The verse without cantillation marks and without the letter that marks the end of a section.
     */
    private function plainVerse(string $usxCode, int $chapter, int $verse): ?string
    {
        $words = HebrewVerse::query()->firstWhere(['usx_code' => $usxCode, 'chapter' => $chapter, 'verse' => $verse])?->annotatedWords();
        if ($words === null) {
            return null;
        }
        $text = implode('', array_map(static fn (array $word): string => $word['plain'].$word['plain_after'].($word['joined'] ? '' : ' '), $words));

        return preg_replace('/׃\s*[פס]$/u', '׃', trim($text));
    }

    /**
     * The panel that explains a word of the text.
     */
    public function word(string $usxCode, int $chapter, int $verse, int $i): JsonResponse
    {
        $hebrewVerse = HebrewVerse::query()
            ->where('usx_code', $usxCode)
            ->where('chapter', $chapter)
            ->where('verse', $verse)
            ->firstOrFail();
        $word = $hebrewVerse->words[$i] ?? abort(404);
        $annotatedWord = $hebrewVerse->annotatedWords()[$i];

        return response()->json(view('hebrewText.wordPanel', [
            'word' => $annotatedWord,
            'aramaic' => $this->morphologyService->isAramaic($word['morph']),
            'parts' => $this->describeParts($word),
            'hebrewWord' => $annotatedWord['strong'] === null
                ? null
                : HebrewWord::query()->with('meanings')->firstWhere('strong', $annotatedWord['strong']),
            'idPrefix' => "hebrew_meaning_{$hebrewVerse->gepi}_{$i}",
        ])->render());
    }

    /**
     * The segments of a verse with their meaning, which take the place of its text.
     */
    public function verseAnalysis(Request $request, string $gepi): Response
    {
        $hebrewVerse = HebrewVerse::query()->where('gepi', $gepi)->firstOrFail();
        $chapterVerses = HebrewVerse::query()
            ->where('usx_code', $hebrewVerse->usx_code)
            ->where('chapter', $hebrewVerse->chapter)
            ->orderBy('verse')
            ->get();
        $verseAnalyses = $this->verseAnalysisService->forChapter($hebrewVerse->usx_code, $hebrewVerse->chapter, $chapterVerses);

        $response = response()->view('hebrewText.verseAnalysis', [
            'segments' => $verseAnalyses[$hebrewVerse->verse] ?? abort(404),
            'words' => $hebrewVerse->annotatedWords(),
        ]);
        $response->setEtag(hash('sha256', (string) $response->getContent()));
        $response->setPublic();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('must-revalidate');
        $response->isNotModified($request);

        return $response;
    }

    private function parseReference(string $reference): ?BookRef
    {
        try {
            return CanonicalReference::fromString($reference, $this->translationService->getDefaultTranslation()->id)->bookRefs[0] ?? null;
        } catch (ParsingException) {
            return null;
        }
    }

    /**
     * The verses the reference names explicitly; none if it names a whole chapter.
     *
     * @param  iterable<HebrewVerse>  $hebrewVerses
     * @return list<string>
     */
    private function highlightedGepis(iterable $hebrewVerses, ?BookRef $bookRef): array
    {
        $chapterRanges = collect($bookRef?->chapterRanges)->filter(
            static fn (ChapterRange $chapterRange): bool => count($chapterRange->chapterRef->verseRanges) > 0
                || count($chapterRange->untilChapterRef->verseRanges ?? []) > 0
        );

        return collect($hebrewVerses)
            ->filter(static fn (HebrewVerse $hebrewVerse): bool => $chapterRanges->contains(
                static fn (ChapterRange $chapterRange): bool => $chapterRange->hasVerse($hebrewVerse->chapter, $hebrewVerse->verse)
            ))
            ->pluck('gepi')
            ->all();
    }

    /**
     * Pairs the prefixes, the stem and the suffixes of the word with their grammatical description.
     *
     * @param  array{text: string, lemma: string, morph: string}  $word
     * @return list<array{text: string, plain: string, description: string, meaning: ?string}>
     */
    private function describeParts(array $word): array
    {
        $lemmas = explode('/', $word['lemma']);
        $descriptions = $this->morphologyService->describe($word['morph']);

        return array_map(
            static fn (string $text, int $position): array => [
                'text' => $text,
                'plain' => HebrewNormalizer::withoutAccents($text),
                'description' => $descriptions[$position] ?? '',
                'meaning' => config('hebrew.prefixes')[$lemmas[$position] ?? '']['meaning'] ?? null,
            ],
            explode('/', $word['text']),
            array_keys(explode('/', $word['text'])),
        );
    }
}
