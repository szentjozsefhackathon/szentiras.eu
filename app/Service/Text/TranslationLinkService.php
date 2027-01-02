<?php

namespace SzentirasHu\Service\Text;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Repository\BookRepository;
use SzentirasHu\Data\UsxCodes;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Service\Hebrew\HebrewTextService;
use SzentirasHu\Service\Hebrew\HebrewVersification;
use SzentirasHu\Service\Reference\BookRef;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRange;
use SzentirasHu\Service\Reference\ChapterRef;
use SzentirasHu\Service\Reference\PsalmNumberingService;
use SzentirasHu\Service\Reference\ReferenceService;

/**
 * The links of the translation switcher: only the translations and original texts that contain the
 * displayed text are listed.
 *
 * @phpstan-type TranslationLink array{id: ?int, link: string, abbrev: string, comparable: bool}
 */
class TranslationLinkService
{
    public function __construct(
        protected BookRepository $bookRepository,
        protected BookService $bookService,
        protected ReferenceService $referenceService,
        protected TranslationService $translationService,
        protected PsalmNumberingService $psalmNumberingService,
        protected HebrewTextService $hebrewTextService,
        protected HebrewVersification $hebrewVersification,
    ) {}

    /**
     * The original texts come last. `comparable` tells whether the text can be shown next to the
     * displayed one.
     *
     * @param  Collection<int, Translation>  $translations
     * @return list<TranslationLink>
     */
    public function getLinks(CanonicalReference $reference, Translation $displayedTranslation, Collection $translations): array
    {
        [$greek, $others] = $translations->partition(fn (Translation $translation): bool => $translation->abbrev === 'GNT');

        $links = $others->concat($greek)
            ->filter(fn (Translation $translation): bool => $translation->abbrev === $displayedTranslation->abbrev
                || $this->contains($translation, $reference, $displayedTranslation))
            ->map(fn (Translation $translation): array => $this->link(
                $translation->id,
                $translation->abbrev,
                $translation->abbrev === 'GNT'
                    ? '/GNT/'.str_replace(' ', '', $reference->toString())
                    : $this->translationUrl($reference, $displayedTranslation, $translation),
                true
            ))
            ->values()
            ->all();

        $hebrewLink = $this->hebrewLink($reference, $displayedTranslation);
        if ($hebrewLink !== null) {
            $links[] = $this->link(null, 'WLC', $hebrewLink, false);
        }

        return $links;
    }

    /**
     * The links of a Hebrew chapter; the Hebrew text itself comes last.
     *
     * @param  Book  $book  The book in the default translation
     * @param  BookRef|null  $requestedBookRef  The requested passage, null if there is none
     * @param  Collection<int, Translation>  $translations
     * @return list<TranslationLink>
     */
    public function getLinksFromHebrew(Book $book, int $chapter, ?BookRef $requestedBookRef, Collection $translations): array
    {
        $defaultTranslation = $this->translationService->getDefaultTranslation();
        $links = [];
        foreach ($translations as $translation) {
            $chapterRef = $this->hasSameVerseNumbers($translation, $book->usx_code, $chapter, $requestedBookRef)
                ? $requestedBookRef->chapterRanges[0]->chapterRef
                : new ChapterRef($chapter);
            $bookRef = new BookRef($book->abbrev);
            $bookRef->addChapterRange(new ChapterRange($chapterRef));
            $reference = new CanonicalReference([$bookRef], $defaultTranslation->id);
            if ($this->contains($translation, $reference, $defaultTranslation)) {
                $links[] = $this->link($translation->id, $translation->abbrev, $this->translationUrl($reference, $defaultTranslation, $translation), true);
            }
        }
        $links[] = $this->link(null, 'WLC', $this->hebrewUrl("{$book->abbrev}{$chapter}"), false);

        return $links;
    }

    /**
     * Whether the requested verses of the Hebrew chapter have the same numbers in the translation.
     *
     * @phpstan-assert-if-true BookRef $requestedBookRef
     */
    private function hasSameVerseNumbers(Translation $translation, string $usxCode, int $chapter, ?BookRef $requestedBookRef): bool
    {
        $chapterRanges = $requestedBookRef->chapterRanges ?? [];
        if (count($chapterRanges) !== 1 || $chapterRanges[0]->untilChapterRef !== null) {
            return false;
        }
        $firstVerse = $this->firstVerse($chapterRanges[0]->chapterRef->verseRanges);

        return $this->hebrewVersification->fromHebrew($translation->abbrev, $usxCode, $chapter, $firstVerse) === $firstVerse;
    }

    private function translationUrl(CanonicalReference $reference, Translation $displayedTranslation, Translation $translation): string
    {
        $reference = $this->psalmNumberingService->convert($reference, $displayedTranslation, $translation);

        return '/'.$this->referenceService->getCanonicalUrl($reference, $translation->id);
    }

    /**
     * @return TranslationLink
     */
    private function link(?int $id, string $abbreviation, string $link, bool $comparable): array
    {
        return ['id' => $id, 'link' => $link, 'abbrev' => $abbreviation, 'comparable' => $comparable];
    }

    private function contains(Translation $translation, CanonicalReference $reference, Translation $displayedTranslation): bool
    {
        $reference = $this->psalmNumberingService->convert($reference, $displayedTranslation, $translation);
        foreach ($reference->bookRefs as $bookRef) {
            $usxCode = UsxCodes::getUsxFromBookAbbrevAndTranslation($bookRef->bookId, $displayedTranslation->abbrev);
            if ($usxCode === null) {
                return false;
            }
            if ($translation->abbrev === 'GNT') {
                if (! $this->existsInGreek($usxCode)) {
                    return false;
                }

                continue;
            }
            $book = $this->bookRepository->getByUsxCodeForTranslation($usxCode, $translation);
            if ($book === null || ! $this->bookContains($book, $translation, $bookRef)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether every passage begins within the book, so the additions to Daniel are not looked for in
     * the translations of the Hebrew canon. The ends are not checked: the numbering may differ there.
     */
    private function bookContains(Book $book, Translation $translation, BookRef $bookRef): bool
    {
        foreach ($bookRef->chapterRanges as $chapterRange) {
            $lastVerse = $this->bookService->getVerseCount($book, $chapterRange->chapterRef->chapterId, $translation);
            if ($lastVerse === null || $this->firstVerse($chapterRange->chapterRef->verseRanges) > $lastVerse) {
                return false;
            }
        }

        return true;
    }

    private function existsInGreek(string $usxCode): bool
    {
        return in_array($usxCode, UsxCodes::newTestamentUsx(), true)
            && cache()->rememberForever("greek_verse_exists_{$usxCode}", fn (): bool => GreekVerse::query()->where('usx_code', $usxCode)->exists());
    }

    /**
     * The Hebrew pages show a single chapter with the book abbreviations of the default translation.
     * The verses are kept only if the translation numbers them like the Hebrew text.
     */
    private function hebrewLink(CanonicalReference $reference, Translation $displayedTranslation): ?string
    {
        if (! config('hebrew.enabled') || count($reference->bookRefs) !== 1) {
            return null;
        }

        $usxCode = UsxCodes::getUsxFromBookAbbrevAndTranslation($reference->bookRefs[0]->bookId, $displayedTranslation->abbrev);
        $book = $this->hebrewTextService->getBooks()->firstWhere('usx_code', $usxCode);
        if ($usxCode === null || $book === null) {
            return null;
        }

        $reference = $this->psalmNumberingService->convert($reference, $displayedTranslation, $this->translationService->getDefaultTranslation());
        $chapterRanges = $reference->bookRefs[0]->chapterRanges;
        if ($chapterRanges === []) {
            return HebrewVerse::query()->where('usx_code', $usxCode)->exists() ? $this->hebrewUrl($book->abbrev) : null;
        }

        $chapter = $chapterRanges[0]->chapterRef->chapterId;
        if (! HebrewVerse::query()->where('usx_code', $usxCode)->where('chapter', $chapter)->exists()) {
            return null;
        }
        if (! $this->hebrewVersification->supports($displayedTranslation->abbrev)) {
            return $this->hebrewUrl("{$book->abbrev}{$chapter}");
        }

        $firstVerse = $this->firstVerse($chapterRanges[0]->chapterRef->verseRanges);
        $hebrewVerse = $this->hebrewVersification->toHebrew($displayedTranslation->abbrev, $usxCode, $chapter, $firstVerse);
        if ($hebrewVerse === null) {
            return null;
        }
        if ($hebrewVerse !== $firstVerse) {
            return $this->hebrewUrl("{$book->abbrev}{$chapter}");
        }

        $hebrewReference = $this->referenceService->translateReference($reference, $this->translationService->getDefaultTranslation()->id);

        return $this->hebrewUrl(str_replace(' ', '', $hebrewReference->toString()));
    }

    private function hebrewUrl(string $reference): string
    {
        return route('hebrewText.show', $reference, false);
    }

    /**
     * @param  \SzentirasHu\Service\Reference\VerseRange[]  $verseRanges
     */
    private function firstVerse(array $verseRanges): int
    {
        return $verseRanges === [] ? 1 : ($verseRanges[0]->verseRef->verseId ?? 1);
    }
}
