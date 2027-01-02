<?php

namespace SzentirasHu\Http\Controllers\Display;

use Cache;
use Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Redirect;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Service\Kaldi1626\Kaldi1626TextService;
use SzentirasHu\Service\MarginNote\MarginNoteService;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRequestGuard;
use SzentirasHu\Service\Reference\ParsingException;
use SzentirasHu\Service\Reference\PsalmNumberingService;
use SzentirasHu\Service\Reference\ReferenceService;
use SzentirasHu\Service\Text\TextService;
use SzentirasHu\Service\VerseContainer;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Entity\Verse;
use SzentirasHu\Data\Repository\BookRepository;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Data\Repository\VerseRepository;
use SzentirasHu\Data\Repository\ReadingPlanRepository;
use SzentirasHu\Data\BookCommonNames;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Models\BookIntroduction;
use SzentirasHu\Models\DailyReading;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Models\Media;
use SzentirasHu\Data\Entity\Place;
use SzentirasHu\Data\Entity\PlaceVerse;
use SzentirasHu\Service\Text\BookService;
use SzentirasHu\Service\Text\TranslationLinkService;
use SzentirasHu\Service\Text\TranslationService;
use View;
use SzentirasHu\Service\Reference\NumberingSchemeService;
use SzentirasHu\Data\Enum\BookGroup;
use SzentirasHu\Models\ChapterPicture;
use SzentirasHu\Service\Editor\EditorService;
use SzentirasHu\Service\Ai\CommentaryService;
use SzentirasHu\Service\Cdn\CacheTagCollector;
use SzentirasHu\Service\FamousPassage\PericopePageService;



/**
 *
 * @author berti
 */
class TextDisplayController extends Controller
{


    /**
     * @var \SzentirasHu\Data\Repository\TranslationRepository
     */
    private $translationRepository;
    /**
     * @var \SzentirasHu\Data\Repository\BookRepository
     */
    private $bookRepository;
    /**
     * @var \SzentirasHu\Data\Repository\VerseRepository
     */
    private $verseRepository;
    /**
     * @var \SzentirasHu\Data\Repository\ReadingPlanRepository
     */
    private $readingPlanRepository;

    private $referenceService;
    /**
     * @var \SzentirasHu\Service\Text\TextService
     */
    private $textService;

    /**
     * @var \SzentirasHu\Service\Reference\NumberingSchemeService
     */
    private $numberingSchemeService;

    /**
     * @var \SzentirasHu\Service\Ai\CommentaryService
     */
    private $commentaryService;
    function __construct(TranslationRepository $translationRepository, BookRepository $bookRepository, VerseRepository $verseRepository, ReadingPlanRepository $readingPlanRepository, ReferenceService $referenceService, TextService $textService, NumberingSchemeService $numberingSchemeService, CommentaryService $commentaryService, protected BookService $bookService, protected TranslationService $translationService, protected EditorService $editorService, protected ChapterRequestGuard $chapterRequestGuard, protected CacheTagCollector $cacheTagCollector, protected PericopePageService $pericopePageService, protected TranslationLinkService $translationLinkService, protected PsalmNumberingService $psalmNumberingService, protected MarginNoteService $marginNoteService, protected Kaldi1626TextService $kaldi1626TextService)
    {
        $this->translationRepository = $translationRepository;
        $this->bookRepository = $bookRepository;
        $this->verseRepository = $verseRepository;
        $this->readingPlanRepository = $readingPlanRepository;
        $this->referenceService = $referenceService;
        $this->textService = $textService;
        $this->numberingSchemeService = $numberingSchemeService;
        $this->commentaryService = $commentaryService;
    }

    private function commentaryGenerationPossible(): bool
    {
        return $this->commentaryService->commentaryGenerationPossible();
    }

    private function canGenerateCommentary(): bool
    {
        return $this->commentaryService->canGenerateCommentary($this->editorService->currentIsEditor());
    }

    public function showTranslationList()
    {
        $translations = $this->translationRepository->getAllOrderedByDenom();
        return View::make('textDisplay.translationList', [
            'translations' => $translations
        ]);
    }

    public function showTranslation($translationAbbrev)
    {
        $allTranslation = $this->translationRepository->getAll();
        $translation = $this->translationRepository->getByAbbrev($translationAbbrev);
        if (!$allTranslation->contains($translation)) {
            return $this->handleDisabledTranslations($translation);
        }
        $this->cacheTagCollector->add(CacheTagCollector::translationTag($translation->abbrev));
        $books = $this->translationRepository->getBooks($translation);
        $bookHeaders = [];
        $toc = request()->has("toc");
        if ($toc) {
            $bookHeaders = Cache::rememberForever("bookHeaders_{$translationAbbrev}", function () use ($books, $translation) {
                $result = [];
                foreach ($books as $book) {
                    $canonicalRef = CanonicalReference::fromString("{$book->abbrev}", $translation->id);
                    $verses = $this->textService->getTranslatedVerses($canonicalRef, $translation, Verse::getHeadingTypes($translation->abbrev));
                    $result[$book->abbrev] = $this->getBookViewArray($book, $verses, $translation, $canonicalRef, $canonicalRef, false);
                }
                return $result;
            });
        }
        return View::make(
            'textDisplay.translation',
            [
                'translation' => $translation,
                'books' => $books,
                'bookHeaders' => $bookHeaders,
                'toc' => $toc,
                'teaser' => "A(z) {$translation->name} ({$translation->abbrev}) bibliafordítás online olvasható a Szentíráson: az Ó- és Újszövetség könyvei fejezetenként, kereséssel és más magyar fordításokkal párhuzamosan.",
            ]
        );
    }

    /**
     * A link without a translation ("/Mt 2,13-18") opens the passage's picture page when it has
     * one. Reading plans and links that ask for a special view keep the normal layout. The
     * redirect is temporary, because the page can be unpublished.
     */
    public function showReferenceText($reference)
    {
        $passage = request()->hasAny(['fullContext', 'media', 'compare', 'scheme']) ? null : $this->picturePageOf($reference);
        if ($passage !== null) {
            return redirect()->route('famousPassages.show', $passage);
        }

        return $this->showTranslatedReferenceText(null, $reference);
    }

    private function picturePageOf(string $reference): ?FamousPassage
    {
        $translation = $this->translationService->getDefaultTranslation();
        try {
            return $this->pericopePageService->findExact(CanonicalReference::fromString($reference, $translation->id), $translation);
        } catch (ParsingException) {
            return null;
        }
    }

    /**
     * The picture pages of the displayed text by container and first verse, and separately those that
     * begin further down the page. A reading standing on its own among others gets a large picture, and
     * so does a chapter opened on its own when the picture page is about all of it: visitors of search engines land there.
     *
     * @param VerseContainer[] $verseContainers
     * @return array{array<int, array<string, list<array{passage: FamousPassage, picture: Picture|null, isLarge: bool, isEager: bool}>>>, list<FamousPassage>}
     */
    private function picturePagesIn(array $verseContainers, Translation $translation, bool $fullContext): array
    {
        $firstVerse = array_key_first($verseContainers[0]->rawVerses ?? []);
        $inText = [];
        $below = [];
        foreach ($this->pericopePageService->pagesByFirstVerse($verseContainers, $translation) as $index => $pagesByVerse) {
            $isWholeChapters = $this->isWholeChapters($verseContainers[$index]);
            $isLargeReading = count($verseContainers) > 1 && ! $fullContext && ! $isWholeChapters;
            foreach ($pagesByVerse as $gepi => $passages) {
                foreach ($passages as $passage) {
                    $isLandingPicture = count($verseContainers) === 1 && $isWholeChapters && ! $fullContext
                        && $this->pericopePageService->coversAll($passage, $verseContainers[$index], $translation);
                    $inText[$index][$gepi][] = [
                        'passage' => $passage,
                        'picture' => $this->pericopePageService->sharePicture($passage),
                        'isLarge' => $isLargeReading || $isLandingPicture,
                        'isEager' => $isLandingPicture,
                    ];
                    if ($index > 0 || (string) $gepi !== (string) $firstVerse) {
                        $below[] = $passage;
                    }
                }
            }
        }

        return [$inText, $below];
    }

    /**
     * The picture behind the header of the page: that of the chapter in which the text begins. Among several
     * passages, as in the readings of a mass, the first one from a Gospel decides.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function backgroundPicture(array $verseContainers, Translation $translation): ?Picture
    {
        $gospels = array_filter(
            $verseContainers,
            static fn (VerseContainer $verseContainer): bool => in_array($verseContainer->book->usx_code, ['MAT', 'MRK', 'LUK', 'JHN'], true)
        );
        foreach ([...$gospels, ...$verseContainers] as $verseContainer) {
            $verse = $verseContainer->getParsedVerses()[0] ?? null;
            if ($verse === null) {
                continue;
            }
            $usxCode = $verseContainer->book->usx_code;
            $chapter = (int) $verse->chapter;
            if ($usxCode === 'PSA') {
                $chapter = $this->psalmNumberingService->convertVerse(
                    $chapter,
                    (int) $verse->numv,
                    $translation,
                    $this->translationService->getDefaultTranslation()
                )[0]['chapter'] ?? $chapter;
            }
            $chapterPicture = ChapterPicture::query()->where('usx_code', $usxCode)->where('chapter', $chapter)->with('picture')->first();
            if ($chapterPicture !== null) {
                return $chapterPicture->picture;
            }
        }

        return null;
    }

    private function isWholeChapters(VerseContainer $verseContainer): bool
    {
        foreach ($verseContainer->bookRef->chapterRanges ?? [] as $chapterRange) {
            if (! empty($chapterRange->chapterRef->verseRanges) || ! empty($chapterRange->untilChapterRef->verseRanges)) {
                return false;
            }
        }

        return true;
    }

    public function showXrefText($translationAbbrev, $reference)
    {
        $translation = $this->translationRepository->getByAbbrev($translationAbbrev ? $translationAbbrev : Config::get('settings.defaultTranslationAbbrev'));
        $canonicalRef = CanonicalReference::fromString($reference, $translation->id);
        $verseContainers = $this->textService->getTranslatedVerses($canonicalRef, $translation);
        $view = view('textDisplay.xrefText', ['verseContainers' => $verseContainers, 'translation' => $translation])->render();
        return response()->json($view);
    }

    private function handleDisabledTranslations($translation) {
        return response()->view("textDisplay.translationNotEnabled", ['translation' => $translation, 'translationInfo' => \Config::get("translations.definitions.{$translation->abbrev}")], 404);
    }

    public function showTranslatedReferenceText($translationAbbrev, $reference, $previousDay = null, $readingPlanDay = null, $nextDay = null)
    {
        try {
            $translation = $this->translationRepository->getByAbbrev($translationAbbrev ? $translationAbbrev : Config::get('settings.defaultTranslationAbbrev'));
            $allTranslation = $this->translationRepository->getAll();
            if (!$allTranslation->contains($translation)) {
                return $this->handleDisabledTranslations($translation);
            }
            $canonicalRef = CanonicalReference::fromString($reference, $translation->id);
            $scheme = request()->query('scheme', 'default');
            if ($scheme === 'vulgata') {
                $canonicalRef = $this->numberingSchemeService->convertReference($canonicalRef, 'vulgata', 'default');
            }
            if ($canonicalRef->isBookLevel()) {
                return $this->bookView($translationAbbrev, $canonicalRef);
            }
            if ($this->chapterRequestGuard->exceedsLimit($canonicalRef, $translation)) {
                return $this->chapterLimitExceeded($canonicalRef, $translation);
            }
            $verseContainers = $this->textService->getTranslatedVerses($canonicalRef, $translation);
            if (empty($verseContainers) || sizeof($verseContainers) == 1 && empty($verseContainers[0]->rawVerses)) {
                $defaultTranslation = $this->translationService->getDefaultTranslation();
                $defaultCanonicalRef = $this->referenceService->translateReference($canonicalRef, $defaultTranslation->id);
                $verseContainers = $this->textService->getTranslatedVerses($defaultCanonicalRef, $defaultTranslation);
                if (empty($verseContainers) || sizeof($verseContainers) == 1 && empty($verseContainers[0]->rawVerses)) {
                    abort(404);
                } else {
                    return $this->referenceFallback($translation, $defaultTranslation, $defaultCanonicalRef);
                }
            }
            $chapterLinks = $canonicalRef->isOneChapter() ?
                $this->createChapterLinks($canonicalRef, $translation)
                : false;
            $fullChaptersIncluded = true;
            foreach ($verseContainers as $verseContainer) {
                $bookRef = $verseContainer->bookRef;
                if (count($bookRef->chapterRanges) > 1) {
                    $fullChaptersIncluded = false;
                    break;
                } else {
                    $chapterRange = $bookRef->chapterRanges[0];
                    if (
                        $chapterRange->untilChapterRef !== null &&
                        $chapterRange->chapterRef->chapterId != $chapterRange->untilChapterRef->chapterId
                        && (!empty($chapterRange->chapterRef->verseRanges) || !empty($chapterRange->untilChapterRef->verseRanges))
                    ) {
                        $fullChaptersIncluded = false;
                        break;
                    } else if (!empty($chapterRange->chapterRef->verseRanges)) {
                        $fullChaptersIncluded = false;
                        break;
                    }
                }
            }
            $fullContext = request()->has("fullContext");
            if ($fullContext) {
                // Collect chapter numbers from verse containers
                $chapterNumbers = [];
                foreach ($verseContainers as $verseContainer) {
                    $chapterNumbers[$verseContainer->bookRef->bookId] = array_merge($verseContainer->bookRef->getIncludedChapters(), $chapterNumbers[$verseContainer->bookRef->bookId] ?? []);
                    $chapterNumbers[$verseContainer->bookRef->bookId] = array_unique($chapterNumbers[$verseContainer->bookRef->bookId]);
                    // sort the array
                    sort($chapterNumbers[$verseContainer->bookRef->bookId]);
                }
                // Create a new canonical reference with the collected chapter numbers
                // ["Mt" => [1,2], "Mk" => [2,3]] should be "Mt1;2;3;Mk3"
                $chapterReferences = [];
                foreach ($chapterNumbers as $bookId => $chapters) {
                    $chapterReferences[] = $bookId . implode(';', $chapters);
                }
                $chapterReferenceString = implode(';', $chapterReferences);
                $fullContextVerseContainers = $this->textService->getTranslatedVerses(CanonicalReference::fromString($chapterReferenceString, $translation->id), $translation);
                $highlightedGepis = [];
                foreach ($verseContainers as $verseContainer) {
                    $highlightedGepis = array_merge($highlightedGepis, array_map(fn($k) => "{$k}", array_keys($verseContainer->rawVerses)));
                }
            }
            $chapterMedia = [];
            $hasMedia = false;
            foreach ($verseContainers as $verseContainer) {
                foreach ($verseContainer->getParsedVerses() as $verseData) {
                    $key = "{$verseData->book->usx_code}_{$verseData->chapter}";
                    if (array_key_exists($key, $chapterMedia)) {
                        continue;
                    }
                    $hasMedia = Media::where('usx_code', $verseData->book->usx_code)
                        ->where('chapter', $verseData->chapter)
                        ->exists();
                    $chapterMedia[$key] = $hasMedia;
                }
            }

            $mediaEnabled = request()->has("media");
            if ($mediaEnabled) {
                $mediaVerses = [];
                foreach ($verseContainers as $verseContainer) {
                    foreach ($verseContainer->getParsedVerses() as $verseData) {
                        $key = "{$verseData->book->usx_code}_{$verseData->chapter}";
                        if (array_key_exists($key, $chapterMedia) && $chapterMedia[$key] === true) {
                            $media = Media::where('usx_code', $verseData->book->usx_code)
                                ->where('chapter', $verseData->chapter)
                                ->get();
                            if (!$media->isEmpty()) {
                                // now we have the media for the whole chapter
                                $chapterMedia[$key] = $media;
                            }
                        }
                    }
                }

                foreach ($chapterMedia as $book_chapter => $mediaItems) {
                    if (is_bool($mediaItems)) {
                        continue;
                    }
                    $bookNumber = explode("_", $book_chapter)[0];
                    $book = $this->bookService->getBookByUsxCodeTranslation($bookNumber, $translation->abbrev);
                    $chapterNumber = (int) explode("_", $book_chapter)[1];
                    $verseMedia = [];
                    foreach ($mediaItems as $mediaItem) {
                        $verseMedia[$mediaItem->verse][] = $mediaItem;
                    }
                    // now we have media items for all verses in the chapter
                    foreach ($verseMedia as $verse => $mediaItems) {
                        $chapterLength = $this->bookService->getVerseCount($book, $chapterNumber, $translation);
                        if ($verse <= $chapterLength) {
                            $mediaVerses["{$bookNumber}_{$chapterNumber}_{$verse}"] = $mediaItems;
                        } else {
                            $otherMedia["{$bookNumber}_{$chapterNumber}"] = array_merge($otherMedia["{$bookNumber}_{$chapterNumber}"] ?? [], $mediaItems);
                        }
                    }
                }
            }

            // Commentaries are loaded client-side from /api/commentaries/content so
            // these pages stay safe for the CDN to cache (see CommentaryEditorController).
            $displayContainers = $fullContextVerseContainers ?? $verseContainers;

            // Fetch places for each verse container
            $parsedPlaces = [];
            $verseToPlaces = [];
            $verseTriples = [];
            $tripleToContainer = [];
            $containerIndex = 0;
            foreach ($displayContainers as $verseContainer) {
                foreach ($verseContainer->getParsedVerses() as $verseData) {
                    $key = $verseData->book->usx_code . ':' . $verseData->chapter . ':' . $verseData->numv;
                    $verseTriples[$key] = [
                        'book_code' => $verseData->book->usx_code,
                        'chapter_number' => $verseData->chapter,
                        'verse_number' => $verseData->numv,
                    ];
                    $tripleToContainer[$key] = $containerIndex;
                }
                $containerIndex++;
            }

            if (!empty($verseTriples)) {
                $placeVerses = PlaceVerse::with(['place' => fn ($query) => $query->withCoordinates()])
                    ->where(function ($query) use ($verseTriples) {
                        foreach ($verseTriples as $triple) {
                            $query->orWhere(function ($q) use ($triple) {
                                $q->where('book_code', $triple['book_code'])
                                    ->where('chapter_number', $triple['chapter_number'])
                                    ->where('verse_number', $triple['verse_number']);
                            });
                        }
                    })
                    ->get();

                // Group by container index and by verse
                $placesByContainer = [];
                foreach ($placeVerses as $placeVerse) {
                    // Skip places without coordinates
                    if (!$placeVerse->place || !$placeVerse->place->lon_lat) {
                        continue;
                    }

                    $key = $placeVerse->book_code . ':' . $placeVerse->chapter_number . ':' . $placeVerse->verse_number;
                    if (isset($tripleToContainer[$key])) {
                        $index = $tripleToContainer[$key];
                        $placesByContainer[$index][] = $placeVerse;

                        // Also map by verse gepi for inline display
                        $gepi = $placeVerse->book_code . '_' . $placeVerse->chapter_number . '_' . $placeVerse->verse_number;
                        if (!isset($verseToPlaces[$gepi])) {
                            $verseToPlaces[$gepi] = [];
                        }
                        $verseToPlaces[$gepi][] = [
                            'type' => $placeVerse->place->type,
                            'name' => $placeVerse->place->name,
                            'comment' => $placeVerse->place->comment,
                            'lon_lat' => $placeVerse->place->lon_lat,
                            'place_id' => $placeVerse->place->id,
                        ];
                    }
                }

                // Build parsed places array
                for ($i = 0; $i < $containerIndex; $i++) {
                    $places = $placesByContainer[$i] ?? [];
                    $parsed = [];
                    foreach ($places as $placeVerse) {
                        $place = $placeVerse->place;
                        $parsed[] = [
                            'type' => $place->type,
                            'name' => $place->name,
                            'comment' => $place->comment,
                            'lon_lat' => $place->lon_lat,
                            'place_id' => $place->id,
                        ];
                    }
                    $parsedPlaces[] = $parsed;
                }
            } else {
                // No verses, fill with empty arrays
                for ($i = 0; $i < $containerIndex; $i++) {
                    $parsedPlaces[] = [];
                }
            }

            $scrollTo = $canonicalRef->toGepi();

            $passageTitles = $fullContext || $readingPlanDay ? [] : DailyReading::titlesFor($canonicalRef);
            if (count($passageTitles) !== count($verseContainers)) {
                $passageTitles = [];
            }

            // Handle comparison translation
            $compareAbbrev = request()->query('compare');
            $compareTranslation = null;
            $compareVerseContainers = null;
            $compareGreekVerses = null;
            $comparePsalmVerses = [];

            if ($compareAbbrev) {
                $compareTranslation = $this->translationRepository->getByAbbrev($compareAbbrev);
                if ($compareTranslation && $allTranslation->contains($compareTranslation) && $compareAbbrev !== $translationAbbrev) {
                    if ($compareAbbrev === 'GNT') {
                        // GNT verses are stored separately from regular translations, so we align
                        // the Greek text to the verses being displayed in the primary translation.
                        $compareGreekVerses = $this->getGreekVersesForContainers($displayContainers);
                    } else {
                        $compareCanonicalRef = $this->referenceService->translateReference(
                            $this->psalmNumberingService->convert($canonicalRef, $translation, $compareTranslation),
                            $compareTranslation->id
                        );
                        $compareVerseContainers = $this->textService->getTranslatedVerses($compareCanonicalRef, $compareTranslation);
                        $comparePsalmVerses = $this->pairPsalmVerses($compareVerseContainers, $compareTranslation, $translation);
                    }
                }
            }

            $translations = $this->translationRepository->getAllOrderedByDenom();
            $pageHeading = $this->getChapterPageHeading($verseContainers);
            $picturePage = $this->pericopePageService->findExact($canonicalRef, $translation);
            [$picturePagesInText, $picturePagesBelow] = $this->picturePagesIn($displayContainers, $translation, $fullContext);

            return View::make('textDisplay.verses')->with([
                'fullChaptersIncluded' => $fullChaptersIncluded,
                'highlightedGepis' => $highlightedGepis ?? [],
                'fullContext' => $fullContext,
                'scrollTo' => $fullContext ? $scrollTo : null,
                 'mediaEnabled' => $mediaEnabled,
                'hasMedia' => $hasMedia,
                'previousDay' => $previousDay,
                'readingPlan' => $readingPlanDay ? $readingPlanDay->plan : null,
                'readingPlanDay' => $readingPlanDay,
                'nextDay' => $nextDay,
                'canonicalRef' => str_replace(" ", "%20", $canonicalRef->toString()),
                'verseContainers' => $fullContextVerseContainers ?? $verseContainers,
                'passageTitles' => $passageTitles,
                'parsedPlaces' => $parsedPlaces,
                'verseToPlaces' => $verseToPlaces,
                'translation' => $translation,
                'translations' => $translations,
                'canonicalUrl' => $this->referenceService->getCanonicalUrl($canonicalRef, $translation->id),
                'seoUrl' => $this->referenceService->getSeoUrl($canonicalRef, $translation->id),
                'metaTitle' => $this->getTitle($verseContainers, $translation, $pageHeading),
                'metaReference' => $this->getReference($verseContainers),
                'pageHeading' => $pageHeading,
                'bookIntroductionLink' => $this->bookIntroductionLink($verseContainers, $translation),
                'famousPassages' => $this->famousPassagesIn($verseContainers, $translation),
                'picturePage' => $picturePage,
                'picturePageImage' => $picturePage === null ? null : $this->pericopePageService->sharePicture($picturePage),
                'backgroundPicture' => $this->backgroundPicture($verseContainers, $translation),
                'picturePagesInText' => $picturePagesInText,
                'picturePagesBelow' => $compareTranslation
                    ? $this->pericopePageService->findOverlapping($displayContainers, $translation)
                        ->reject(fn (FamousPassage $passage): bool => $passage->id === $picturePage?->id)
                    : $picturePagesBelow,
                'marginNotes' => $compareTranslation ? [] : $this->marginNoteService->forContainers($displayContainers, $translation),
                'teaser' => $this->buildMetaDescription($verseContainers, $translation),
                'chapterLinks' => $chapterLinks,
                'media' => $mediaVerses ?? [],
                'otherMedia' => $otherMedia ?? [],
                'isEditor' => $this->editorService->currentIsEditor(),
                'canGenerateCommentary' => $this->canGenerateCommentary(),
                'commentaryGenerationPossible' => $this->commentaryGenerationPossible(),
                'translationLinks' => $this->translationLinkService->getLinks($canonicalRef, $translation, $translations),
                'kaldi1626Url' => $this->kaldi1626Url($verseContainers),
                'compareTranslation' => $compareTranslation,
                'compareVerseContainers' => $compareVerseContainers,
                'compareGreekVerses' => $compareGreekVerses,
                'comparePsalmVerses' => $comparePsalmVerses
            ]);
        } catch (ParsingException $e) {
            // as this doesn't look like a valid reference
            abort(404);
        }
    }

    /**
     * The chapter in the Káldi Bible of 1626, only for a page of a single passage.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function kaldi1626Url(array $verseContainers): ?string
    {
        $verse = count($verseContainers) === 1 ? ($verseContainers[0]->getParsedVerses()[0] ?? null) : null;

        return $verse === null
            ? null
            : $this->kaldi1626TextService->chapterUrl($verseContainers[0]->book->usx_code, (int) $verse->chapter);
    }

    /**
     * Tells which displayed verses belong to the verses of a translation that numbers the Psalms
     * differently; empty if the numbers are the same.
     *
     * @param VerseContainer[] $compareVerseContainers
     * @return array<int, array<string, list<string>>> container index => "chapter:verse" in the compared translation => the same in the displayed one
     */
    private function pairPsalmVerses(array $compareVerseContainers, Translation $compareTranslation, Translation $translation): array
    {
        if (! $this->psalmNumberingService->isNumberedDifferently($compareTranslation, $translation)) {
            return [];
        }

        $pairs = [];
        foreach (array_values($compareVerseContainers) as $index => $verseContainer) {
            if ($verseContainer->book->usx_code !== 'PSA') {
                continue;
            }
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $pairs[$index]["{$verse->chapter}:{$verse->numv}"] = array_map(
                    static fn (array $place): string => "{$place['chapter']}:{$place['verse']}",
                    $this->psalmNumberingService->convertVerse((int) $verse->chapter, (int) $verse->numv, $compareTranslation, $translation)
                );
            }
        }

        return $pairs;
    }

    /**
     * Collect the Greek (GNT) verses that line up with the verses displayed in the primary
     * translation, grouped per verse container so the comparison view can render them side by side.
     *
     * @param VerseContainer[] $verseContainers
     * @return array<int, \Illuminate\Support\Collection<int, GreekVerse>>
     */
    private function getGreekVersesForContainers(array $verseContainers): array
    {
        $compareGreekVerses = [];
        foreach ($verseContainers as $verseContainer) {
            $triples = [];
            foreach ($verseContainer->getParsedVerses() as $verseData) {
                $triples[] = [
                    'usx_code' => $verseData->book->usx_code,
                    'chapter' => $verseData->chapter,
                    'verse' => $verseData->numv,
                ];
            }

            if (empty($triples)) {
                $compareGreekVerses[] = collect();
                continue;
            }

            $compareGreekVerses[] = GreekVerse::query()
                ->withVerseAnalysisAvailability()
                ->where(function ($query) use ($triples) {
                    foreach ($triples as $triple) {
                        $query->orWhere(function ($subQuery) use ($triple) {
                            $subQuery->where('usx_code', $triple['usx_code'])
                                ->where('chapter', $triple['chapter'])
                                ->where('verse', $triple['verse']);
                        });
                    }
                })
                ->orderBy('chapter')
                ->orderBy('verse')
                ->get();
        }

        return $compareGreekVerses;
    }

    public function showReadingPlanList()
    {
        $readingPlans = $this->readingPlanRepository->getAll();
        return View::make('textDisplay.readingPlanList', [
            'readingPlans' => $readingPlans
        ]);
    }

    public function showReadingPlan($id)
    {
        $readingPlan = $this->readingPlanRepository->getReadingPlanByPlanId($id);
        return View::make('textDisplay.readingPlanDayList', [
            'readingPlan' => $readingPlan
        ]);
    }

    public function showReadingPlanDay($planId, $dayNumber)
    {
        $readingPlan = $this->readingPlanRepository->getReadingPlanByPlanId($planId);
        if (!$readingPlan) {
            return Redirect::to('/');
        }

        $readingPlanDay = $readingPlan->days()->where('day_number', '=', $dayNumber)->first();
        if (!$readingPlanDay) {
            return Redirect::to('/');
        }

        $previousDay = $readingPlan->days()->where('day_number', '=', $dayNumber - 1)->first();
        $nextDay = $readingPlan->days()->where('day_number', '=', $dayNumber + 1)->first();

        return $this->showTranslatedReferenceText(null, $readingPlanDay->verses, $previousDay, $readingPlanDay, $nextDay);
    }

    private function bookView($translationAbbrev, CanonicalReference $canonicalRef)
    {
        $translation = $this->translationRepository->getByAbbrev($translationAbbrev ? $translationAbbrev : Config::get('settings.defaultTranslationAbbrev'));
        $translatedRef = $this->referenceService->translateReference($canonicalRef, $translation->id);
        $book = $this->bookRepository->getByAbbrevForTranslation($translatedRef->bookRefs[0]->bookId, $translation);
        if ($book) {
            return View::make('textDisplay.book', [
                ...$this->getBookViewArray($book, $this->textService->getTranslatedVerses($canonicalRef, $translation), $translation, $canonicalRef, $translatedRef),
                'bookGroup' => BookGroup::fromUsxCode($book->usx_code),
                'chapterPictures' => ChapterPicture::query()->where('usx_code', $book->usx_code)->with('picture')->get()->pluck('picture', 'chapter'),
            ]);
        } else {
            $defaultTranslation = $this->translationService->getDefaultTranslation();
            $defaultCanonicalRef = $this->referenceService->translateReference($canonicalRef, $defaultTranslation->id);
            return $this->referenceFallback($translation, $defaultTranslation, $defaultCanonicalRef);
        }
    }

    private function chapterLimitExceeded(CanonicalReference $canonicalRef, Translation $translation)
    {
        $suggestedReference = $this->chapterRequestGuard->suggestReference($canonicalRef, $translation);
        return response()->view(
            "textDisplay.chapterLimitExceeded",
            [
                'translation' => $translation,
                'maxChapters' => ChapterRequestGuard::MAX_CHAPTERS,
                'requestedReference' => $canonicalRef->toString(),
                'suggestedReference' => $suggestedReference ? str_replace(" ", "", $suggestedReference->toString()) : null,
                'pageTitle' => 'Túl hosszú hivatkozás - Szentírás.eu',
            ],
            422
        );
    }

    private function referenceFallback(Translation $requestedTranslation, Translation $defaultTranslation, CanonicalReference $defaultCanonicalRef) {
        return response()->view(
            "textDisplay.referenceFallback",
            [
                'translation' => $defaultTranslation,
                'requestedTranslation' => $requestedTranslation,
                'canonicalRef' => str_replace(" ", "", $defaultCanonicalRef->toString())
            ],
            404
        );
    }

    /**
     * @param VerseContainer[] $verseContainers 
     */
    private function getBookViewArray($book, array $verseContainers, $translation, $canonicalRef, $translatedRef, $leadVerses = true)
    {
        $chapters = [];
        $groupedVerses = [];

        // Determine heading levels for TOC based on translation config
        $abbrev = $translation->abbrev;
        $headingLevelsRange = Config::get("translations.definitions.{$abbrev}.toc_heading_levels", '5-9');
        if (preg_match('/^(\d)-(\d)$/', $headingLevelsRange, $matches)) {
            $min = $matches[1];
            $max = $matches[2];
            $headingPattern = '/^heading[' . $min . '-' . $max . ']{1}/';
        } else {
            // Fallback to default
            $headingPattern = '/^heading[5-9]{1}/';
        }

        foreach ($verseContainers as $verseContainer) {
            foreach ($verseContainer->rawVerses as $verses) {
                foreach ($verses as $verse) {
                    $type = $verse->getType();
                    if (preg_match($headingPattern, $type)) {
                        $gepi = $verse->gepi;
                        if (!isset($groupedVerses[$gepi])) {
                            $groupedVerses[$gepi] = [];
                        }
                        $groupedVerses[$gepi][] = $verse;
                    }
                }
            }
        }
        $chapterHeadings = [];
        foreach ($groupedVerses as $gepi => $verses) {
            $verseContainer = new VerseContainer($book);
            foreach ($verses as $verse) {
                $verseContainer->addVerse($verse);
            }
            $headings = $this->textService->getHeadings([$verseContainer]);
            if (!empty($headings)) {
                if (!isset($chapterHeadings[$verse->chapter])) {
                    $chapterHeadings[$verse->chapter] = [];
                }
                $chapterHeadings[$verse->chapter] = array_merge($chapterHeadings[$verse->chapter], $headings);
            }
        }
        $leadVerseText = "";
        if ($leadVerses) {
            $firstVerses = $this->verseRepository->getLeadVerses($book->id);

            foreach ($firstVerses as $verse) {
                $type = $verse->getType();
                if ($type == 'text' || $type == 'poemLine') {
                    $verseContainer = new VerseContainer($book);
                    $verseContainer->addVerse($verse);
                    $oldText = "";
                    if (isset($chapters[$verse['chapter']]['leadVerses'])) {
                        if (array_has($chapters[$verse['chapter']]['leadVerses'], $verse['numv'])) {
                            $oldText = $chapters[$verse['chapter']]['leadVerses'][$verse['numv']];
                        }
                    }
                    $verseTeaser = $this->textService->getTeaser([$verseContainer]);
                    $chapters[$verse['chapter']]['leadVerses'][$verse['numv']] = $oldText . $verseTeaser;
                    if (mb_strlen($leadVerseText) < 280 && $verseTeaser !== "") {
                        $leadVerseText = $leadVerseText === "" ? $verseTeaser : "{$leadVerseText} {$verseTeaser}";
                    }
                }
            }
        }
        $allTranslations = $this->translationRepository->getAllOrderedByDenom();
        $introductions = BookIntroduction::query()->forBook($translation->id, $book->usx_code)->get();
        $commonNames = BookCommonNames::alternativesTo($book->usx_code, $book->name);
        $leadingName = BookCommonNames::titleNameFor($book->usx_code, $book->name, $this->isProtestant($translation));
        $bookViewArray = [
            'translation' => $translation,
            'reference' => $translatedRef,
            'book' => $book,
            'bookPageTitle' => $this->bookPageTitle($book, $translation, $leadingName, $introductions->isNotEmpty()),
            'teaser' => $this->bookTeaser($book, $translation, $leadingName, $introductions, $leadVerseText),
            'commonNames' => $commonNames,
            'structuredDataJson' => $this->bookStructuredDataJson($book, $translation, $commonNames),
            'chapters' => $chapters,
            'headings' => $chapterHeadings,
            'introductions' => $introductions,
            'translations' => $allTranslations,
            'translationLinks' => $this->translationLinkService->getLinks($canonicalRef, $translation, $allTranslations),
        ];
        return $bookViewArray;
    }

    /**
     * Leads with the name people search for ("Máté evangéliuma"), keeping the translation's own
     * book name ("Az evangélium Máté szerint") when it differs.
     */
    private function bookPageTitle(Book $book, Translation $translation, ?string $commonName, bool $hasIntroduction): string
    {
        $contents = $hasIntroduction ? 'bevezetés és teljes szöveg' : 'teljes szöveg';
        if ($commonName === null) {
            return "{$book->name} – {$contents} | {$translation->name}";
        }

        return "{$commonName} – {$contents} | {$book->name} ({$translation->abbrev})";
    }

    /**
     * Starts from the book's own introduction when there is one, otherwise from the chapter openings.
     *
     * @param \Illuminate\Support\Collection<int, BookIntroduction> $introductions
     */
    private function bookTeaser(Book $book, Translation $translation, ?string $commonName, $introductions, string $leadVerseText): string
    {
        $introduction = $introductions->firstWhere('is_group', false) ?? $introductions->first();
        $introductionText = '';
        foreach ($introduction === null ? [] : $introduction->paragraphs as $paragraph) {
            if ($paragraph['style'] === 'paragraph') {
                $introductionText = implode('', array_column($paragraph['segments'], 'text'));
                break;
            }
        }
        $names = $commonName === null ? $book->name : "{$commonName} ({$book->name})";
        $text = $introductionText !== '' ? $introductionText : $leadVerseText;

        return trim(Str::limit(trim(preg_replace('/\s+/u', ' ', "{$names} – {$translation->name}. {$text}")), 300, '…', true));
    }

    /**
     * @param list<string> $commonNames
     */
    private function bookStructuredDataJson(Book $book, Translation $translation, array $commonNames): string
    {
        $structuredData = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Book',
            'name' => $book->name,
            'alternateName' => $commonNames ?: null,
            'inLanguage' => 'hu',
            'url' => url("/{$translation->abbrev}/{$book->abbrev}"),
            'isPartOf' => ['@type' => 'Book', 'name' => $translation->name],
        ]);

        return json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /**
     * Link to the introduction on the book page, when the displayed text is from
     * a single book that has an introduction in this translation.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function bookIntroductionLink(array $verseContainers, Translation $translation): ?string
    {
        if (count($verseContainers) !== 1) {
            return null;
        }

        $book = $verseContainers[0]->book;
        $hasIntroduction = BookIntroduction::query()->forBook($translation->id, $book->usx_code)->exists();

        return $hasIntroduction ? "/{$translation->abbrev}/{$book->abbrev}#bevezetes" : null;
    }

    /**
     * The famous passages in the displayed chapter, for a banner that links to their pages.
     * Passages are stored in the default numbering, so a Vulgate-numbered chapter is converted first.
     *
     * @param VerseContainer[] $verseContainers
     * @return \Illuminate\Database\Eloquent\Collection<int, FamousPassage>|null
     */
    private function famousPassagesIn(array $verseContainers, Translation $translation): ?\Illuminate\Database\Eloquent\Collection
    {
        $chapterRanges = count($verseContainers) === 1 ? ($verseContainers[0]->bookRef->chapterRanges ?? []) : [];
        if (count($chapterRanges) !== 1 || $chapterRanges[0]->untilChapterRef !== null) {
            return null;
        }

        $usxCode = $verseContainers[0]->book->usx_code;
        $chapter = (int) $chapterRanges[0]->chapterRef->chapterId;
        if ($this->numberingSchemeService->usesVulgataNumbering($translation->abbrev)) {
            $chapter = $this->numberingSchemeService->defaultChapterOf($usxCode, $chapter);
        }

        return FamousPassage::query()->active()->famous()->inChapter($usxCode, $chapter)->get()
            ->reject(fn (FamousPassage $passage): bool => $passage->hasPublicPicturePage());
    }

    /**
     * Whole-chapter pages lead with what people type ("23. zsoltár", "Máté evangéliuma
     * 5. fejezet") and name the translation the way it is searched ("Károli Biblia"), so the
     * translations of a chapter do not all compete with the same title.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function getTitle(array $verseContainers, Translation $translation, ?string $pageHeading): string
    {
        $chapterSearchName = $this->chapterSearchName($verseContainers, $translation);
        if ($chapterSearchName !== null) {
            $translationName = Config::get("translations.definitions.{$translation->abbrev}.commonName") ?? $translation->name;

            return "{$chapterSearchName} – {$translationName} ({$translation->abbrev})";
        }

        $reference = $this->getReference($verseContainers);

        return $reference !== "" ? "{$reference} – {$translation->name}" : $translation->name;
    }

    /**
     * "23. zsoltár" or "Máté evangéliuma 5. fejezet" for a whole-chapter page, null otherwise.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function chapterSearchName(array $verseContainers, Translation $translation): ?string
    {
        $chapterId = $this->wholeChapterId($verseContainers);
        if ($chapterId === null) {
            return null;
        }

        $book = $verseContainers[0]->book;
        if ($book->usx_code === 'PSA') {
            return "{$chapterId}. zsoltár";
        }
        $bookName = BookCommonNames::titleNameFor($book->usx_code, $book->name, $this->isProtestant($translation))
            ?? BookCommonNames::withoutArticle($book->name);

        return "{$bookName} {$chapterId}. fejezet";
    }

    private function isProtestant(Translation $translation): bool
    {
        return $translation->denom === 'protestáns';
    }

    /**
     * Builds the descriptive heading used by canonical whole-chapter pages.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function getChapterPageHeading(array $verseContainers): ?string
    {
        $chapterId = $this->wholeChapterId($verseContainers);
        if ($chapterId === null) {
            return null;
        }

        $book = $verseContainers[0]->book;
        $isPsalm = $book->usx_code === 'PSA';
        $chapterType = $isPsalm ? 'zsoltár' : 'fejezet';
        $bookName = $isPsalm
            ? (preg_replace('/^A\s+/u', '', $book->name) ?? $book->name)
            : $book->name;

        return "{$bookName} – {$chapterId}. {$chapterType}";
    }

    /**
     * The chapter number when the page shows exactly one whole chapter, null otherwise.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function wholeChapterId(array $verseContainers): ?string
    {
        if (count($verseContainers) !== 1) {
            return null;
        }

        $chapterRanges = $verseContainers[0]->bookRef?->chapterRanges ?? [];
        if (count($chapterRanges) !== 1) {
            return null;
        }

        $chapterRange = $chapterRanges[0];
        $chapterRef = $chapterRange->chapterRef;
        if (
            $chapterRange->untilChapterRef !== null
            || $chapterRef->chapterPart !== null
            || count($chapterRef->verseRanges) !== 0
        ) {
            return null;
        }

        return (string) $chapterRef->chapterId;
    }

    /**
     * The reference in the canonical abbreviation defined by the translation,
     * e.g. "Mt 23,4". Multiple containers are joined with "; ".
     *
     * @param VerseContainer[] $verseContainers
     */
    private function getReference($verseContainers): string
    {
        $references = [];
        foreach ($verseContainers as $verseContainer) {
            if (isset($verseContainer->bookRef)) {
                $references[] = $verseContainer->bookRef->toString();
            }
        }

        return implode('; ', $references);
    }

    /**
     * Builds the page meta description: the reference and translation name
     * followed by the scripture text, so the description is descriptive,
     * unique and long enough for search engines even for short chapters.
     *
     * @param VerseContainer[] $verseContainers
     */
    private function buildMetaDescription($verseContainers, Translation $translation): string
    {
        $reference = $this->getReference($verseContainers);
        $scripture = $this->textService->getTeaser($verseContainers);
        $chapterSearchName = $this->chapterSearchName($verseContainers, $translation);
        if ($chapterSearchName !== null) {
            $reference = "{$chapterSearchName} ({$reference})";
        }
        $prefix = $reference !== "" ? "{$reference} – {$translation->name}." : "{$translation->name}.";

        return trim("{$prefix} {$scripture}");
    }

    /** this only works for one chapter references
     */
    private function createChapterLinks(CanonicalReference $canonicalReference, Translation $translation)
    {
        $currentChapter = $canonicalReference->bookRefs[0]->chapterRanges[0]->chapterRef->chapterId;
        $chapterCount = $this->bookService->getChapterCount($this->bookRepository->getByAbbrevForTranslation($canonicalReference->bookRefs[0]->bookId, $translation), $translation);
        list($prevRef, $nextRef) = $this->referenceService->getPrevNextChapter($canonicalReference, $translation->id);
        $prevLink = $prevRef ?
            $this->referenceService->getCanonicalUrl($prevRef, $translation->id) :
            false;

        $nextLink = $nextRef ?
            $this->referenceService->getCanonicalUrl($nextRef, $translation->id) :
            false;
        return ['prevLink' => $prevLink, 'nextLink' => $nextLink, 'currentChapter' => $currentChapter, 'chapterCount' => $chapterCount];
    }

    public function showPlaceDetails($placeIds)
    {
        $ids = explode(',', $placeIds);
        $places = Place::whereIn('id', $ids)->withCoordinates()->get();
        
        if ($places->isEmpty()) {
            return response()->json('<p class="text-danger">Hely nem található</p>', 200);
        }

        $html = '<div class="place-details">';
        
        // Create a single map container for all places
        $html .= '<div class="place-map-container mb-3" id="placeMapContainer"></div>';
        
        $html .= '<div class="mt-2 small text-muted">';
        $html .= 'A helyek adatai: <a href="https://www.openbible.info/geo/" target="_blank" rel="noopener noreferrer">OpenBible.info</a>';
        $html .= ' (<a href="https://creativecommons.org/licenses/by/4.0/deed.hu" target="_blank" rel="noopener noreferrer">CC BY 4.0</a>).';
        $html .= ' Több bibliai hely azonosítása bizonytalan.';
        $html .= '</div>';
        
        $html .= '</div>';
        
        // Add data attribute with all place coordinates
        $placesData = [];
        foreach ($places as $place) {
            if ($place->lon_lat) {
                $coords = explode(',', $place->lon_lat);
                if (count($coords) === 2) {
                    $placesData[] = [
                        'lat' => trim($coords[1]),
                        'lon' => trim($coords[0]),
                        'name' => $place->name,
                        'type' => $place->type,
                    ];
                }
            }
        }
        
        // Append data as JSON in a script tag for the JavaScript to access
        $html .= '<script type="application/json" id="placeMapData">' . json_encode($placesData) . '</script>';
        
        return response()->json($html);
    }
}
