<?php

namespace SzentirasHu\Http\Controllers\Display;

use SzentirasHu\Data\BookCommonNames;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Service\Reference\BookRef;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRange;
use SzentirasHu\Service\Reference\NumberingSchemeService;
use SzentirasHu\Service\Reference\ParsingException;
use SzentirasHu\Service\Reference\ReferenceService;
use SzentirasHu\Service\Text\BookService;
use SzentirasHu\Service\Text\OriginalTextLandingService;
use SzentirasHu\Service\Text\TextService;
use SzentirasHu\Service\Text\TranslationLinkService;
use SzentirasHu\Service\Text\TranslationService;

class GreekTextController extends Controller
{
    public function __construct(
        protected BookService $bookService,
        protected TranslationService $translationService,
        protected TranslationRepository $translationRepository,
        protected ReferenceService $referenceService,
        protected NumberingSchemeService $numberingSchemeService,
        protected TextService $textService,
        protected TranslationLinkService $translationLinkService,
        protected OriginalTextLandingService $landingService,
    ) {}

    public function show(?string $reference = null)
    {
        $templateTranslation = 7;
        $books = $this->bookService->getBooksForTranslation($this->translationService->getById($templateTranslation));
        $translation = new Translation;
        $translation->abbrev = 'GNT';
        $translation->id = $templateTranslation; // Set ID for consistency

        $book = null;
        $greekVerses = collect();
        $canonicalRef = null;
        $chapters = collect();
        $currentChapter = null;
        $previousChapter = null;
        $nextChapter = null;
        $bookRef = null;
        $highlightedGreekVerseGepis = [];
        $scrollTo = null;

        if ($reference) {
            $requestedChapter = null;
            try {
                $canonicalRef = CanonicalReference::fromString($reference, $templateTranslation);
                $scheme = request()->query('scheme', 'default');
                if ($scheme === 'vulgata') {
                    $canonicalRef = $this->numberingSchemeService->convertReference($canonicalRef, 'vulgata', 'default');
                }

                // Get the first book reference (GNT references should only have one book)
                if (count($canonicalRef->bookRefs) > 0) {
                    $bookRef = $canonicalRef->bookRefs[0];
                    $book = collect($books)->firstWhere('abbrev', $bookRef->bookId);

                    if ($book && count($bookRef->chapterRanges) > 0) {
                        $requestedChapter = $bookRef->chapterRanges[0]->chapterRef->chapterId;
                    }
                }
            } catch (ParsingException $e) {
                // If parsing fails, fall back to treating it as a book abbreviation
                $book = collect($books)->firstWhere('abbrev', $reference);
            }

            if ($book) {
                $chapters = GreekVerse::where('usx_code', $book->usx_code)
                    ->distinct()
                    ->orderBy('chapter')
                    ->pluck('chapter');

                // Reading pages always show a single chapter; default to the first one.
                $currentChapter = $chapters->contains($requestedChapter) ? $requestedChapter : $chapters->first();

                if ($currentChapter !== null) {
                    $greekVerses = GreekVerse::where('usx_code', $book->usx_code)
                        ->where('chapter', $currentChapter)
                        ->withVerseAnalysisAvailability()
                        ->orderBy('verse')
                        ->get();

                    $position = $chapters->search($currentChapter);
                    $previousChapter = $position > 0 ? $chapters[$position - 1] : null;
                    $nextChapter = $position < $chapters->count() - 1 ? $chapters[$position + 1] : null;
                }
            }
        }

        if ($book === null) {
            $firstVerse = GreekVerse::query()->where(['usx_code' => 'JHN', 'chapter' => 1, 'verse' => 1])->first();

            return view('greekText.landing', [
                'translation' => $translation,
                'books' => $books,
                'teaser' => 'A görög Újszövetség teljes szövege online: kattints bármelyik szóra, és megjelenik a magyar jelentése és nyelvtani elemzése. A görög Biblia szövege magyar fordítással párhuzamosan is olvasható.',
                'firstVerse' => $firstVerse,
                'openingTranslation' => $firstVerse === null ? null : $this->landingService->firstVerseTranslation('JHN'),
                'knownPassages' => $this->landingService->knownPassages($books, config('greek.known_passages'), $this->plainVerse(...)),
            ]);
        }

        $hasExplicitVerseSelection = $bookRef !== null
            && collect($bookRef->chapterRanges)->contains(
                static fn (ChapterRange $chapterRange): bool => count($chapterRange->chapterRef->verseRanges) > 0
                    || ($chapterRange->untilChapterRef !== null && count($chapterRange->untilChapterRef->verseRanges) > 0)
            );

        if ($hasExplicitVerseSelection) {
            $highlightedGreekVerses = $greekVerses->filter(
                static function (GreekVerse $greekVerse) use ($bookRef): bool {
                    foreach ($bookRef->chapterRanges as $chapterRange) {
                        $rangeHasExplicitVerseSelection = count($chapterRange->chapterRef->verseRanges) > 0
                            || ($chapterRange->untilChapterRef !== null && count($chapterRange->untilChapterRef->verseRanges) > 0);

                        if ($rangeHasExplicitVerseSelection && $chapterRange->hasVerse($greekVerse->chapter, $greekVerse->verse)) {
                            return true;
                        }
                    }

                    return false;
                }
            );

            $highlightedGreekVerseGepis = $highlightedGreekVerses->pluck('gepi')->all();
            $firstHighlightedGreekVerse = $highlightedGreekVerses->first();
            if ($firstHighlightedGreekVerse !== null) {
                $scrollTo = "{$firstHighlightedGreekVerse->usx_code}_{$firstHighlightedGreekVerse->chapter}_{$firstHighlightedGreekVerse->verse}";
            }
        }

        // Handle parallel comparison translation (read a translation next to the Greek text)
        $compareTranslation = null;
        $compareVerseContainers = null;
        $compareAbbrev = request()->query('compare');
        if ($compareAbbrev && $compareAbbrev !== 'GNT' && $currentChapter !== null) {
            $candidate = $this->translationRepository->getByAbbrev($compareAbbrev);
            if ($this->translationRepository->getAll()->contains($candidate)) {
                try {
                    $chapterRef = CanonicalReference::fromString("{$book->abbrev}{$currentChapter}", $templateTranslation);
                    $compareRef = $this->referenceService->translateReference($chapterRef, $candidate->id);
                    $containers = $this->textService->getTranslatedVerses($compareRef, $candidate);
                    if (! empty($containers)) {
                        $compareTranslation = $candidate;
                        $compareVerseContainers = $containers;
                    }
                } catch (ParsingException $e) {
                    // Reference not available in the comparison translation; skip comparison silently.
                }
            }
        }

        $translationLinks = $this->translationLinkService->getLinks(
            $canonicalRef ?? new CanonicalReference([new BookRef($book->abbrev)], $templateTranslation),
            $translation,
            $this->translationRepository->getAll()
        );

        if ($currentChapter !== null) {
            $heading = BookCommonNames::leadingName($book)." {$currentChapter}. fejezet görögül";
            $teaser = "{$heading}: az eredeti szöveg a görög Újszövetségből, minden szó magyar jelentésével és nyelvtani elemzésével. Magyar fordítással párhuzamosan is olvasható.";
        } else {
            $heading = BookCommonNames::leadingName($book).' görögül';
            $teaser = "{$book->name} görög szövege az Újszövetségből – Görög Újszövetség";
        }

        $gntReferencePath = $currentChapter !== null
            ? "/GNT/{$book->abbrev}{$currentChapter}"
            : '/GNT';
        if ($hasExplicitVerseSelection && $canonicalRef !== null) {
            $gntReferencePath = '/GNT/'.str_replace(' ', '%20', $canonicalRef->toString());
        }

        return view('greekText.gnt', [
            'translation' => $translation,
            'books' => $books,
            'greekVerses' => $greekVerses,
            'book' => $book,
            'chapters' => $chapters,
            'currentChapter' => $currentChapter,
            'previousChapter' => $previousChapter,
            'nextChapter' => $nextChapter,
            'translationLinks' => $translationLinks,
            'heading' => $heading,
            'teaser' => $teaser,
            'compareTranslation' => $compareTranslation,
            'compareVerseContainers' => $compareVerseContainers,
            'highlightedGreekVerseGepis' => $highlightedGreekVerseGepis,
            'scrollTo' => $scrollTo,
            'gntReferencePath' => $gntReferencePath,
        ]);
    }

    private function plainVerse(string $usxCode, int $chapter, int $verse): ?string
    {
        $text = GreekVerse::query()->firstWhere(['usx_code' => $usxCode, 'chapter' => $chapter, 'verse' => $verse])?->text;

        return $text === null ? null : trim(str_replace('¶', '', $text));
    }
}
