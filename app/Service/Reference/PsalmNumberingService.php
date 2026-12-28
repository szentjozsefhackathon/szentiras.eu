<?php

namespace SzentirasHu\Service\Reference;

use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\UsxCodes;

/**
 * Pairs the Psalms of the translations numbered the Vulgate way (KAL) with those of the others.
 *
 * NumberingSchemeService follows the strict Vulgate numbering of the lectionary. The stored text of
 * KAL differs from that: its Psalm 9 ends at verse 21 and the rest stands in chapter 10, together
 * with the Vulgate's own Psalm 10, and Psalm 147 begins at verse 12.
 */
class PsalmNumberingService
{
    private const LAST_VERSE = 999;

    /**
     * Where the chapters are divided differently: [Vulgate chapter, first verse, last verse, default chapter, offset
     * to the default verse]. Outside of these, Psalms 11–145 are one less than the default number.
     */
    private const SPLIT_CHAPTERS = [
        [10, 1, 18, 10, 0],
        [10, 1, 7, 11, 0],
        [113, 1, 8, 114, 0],
        [113, 9, 26, 115, -8],
        [114, 1, 9, 116, 0],
        [115, 1, 10, 116, 9],
        [146, 1, 11, 147, 0],
        [147, 12, 20, 147, 0],
    ];

    public function __construct(protected NumberingSchemeService $numberingSchemeService) {}

    public function isNumberedDifferently(Translation $from, Translation $to): bool
    {
        return $this->numberingSchemeService->usesVulgataNumbering($from->abbrev)
            !== $this->numberingSchemeService->usesVulgataNumbering($to->abbrev);
    }

    /**
     * Renumbers the Psalms of the reference; its other books and its abbreviations stay as they are.
     */
    public function convert(CanonicalReference $reference, Translation $from, Translation $to): CanonicalReference
    {
        if (! $this->isNumberedDifferently($from, $to)) {
            return $reference;
        }

        $segments = $this->segments($from);

        return new CanonicalReference(array_map(
            fn (BookRef $bookRef): BookRef => $bookRef->chapterRanges !== []
                && UsxCodes::getUsxFromBookAbbrevAndTranslation($bookRef->bookId, $from->abbrev) === 'PSA'
                    ? $this->convertBookRef($bookRef, $segments)
                    : $bookRef,
            $reference->bookRefs
        ), $reference->translationId);
    }

    /**
     * The places of a verse in the other numbering.
     *
     * @return list<array{chapter: int, verse: int}>
     */
    public function convertVerse(int $chapter, int $verse, Translation $from, Translation $to): array
    {
        if (! $this->isNumberedDifferently($from, $to)) {
            return [['chapter' => $chapter, 'verse' => $verse]];
        }

        $verses = [];
        foreach ($this->segments($from) as [$fromChapter, $firstVerse, $lastVerse, $toChapter, $offset]) {
            if ($fromChapter === $chapter && $verse >= $firstVerse && $verse <= $lastVerse) {
                $verses[] = ['chapter' => $toChapter, 'verse' => $verse + $offset];
            }
        }

        return $verses;
    }

    /**
     * @return list<array{int, int, int, int, int}> [chapter, first verse, last verse, target chapter, offset to the target verse]
     */
    private function segments(Translation $from): array
    {
        $segments = self::SPLIT_CHAPTERS;
        $splitChapters = array_column(self::SPLIT_CHAPTERS, 0);
        for ($chapter = 1; $chapter <= 150; $chapter++) {
            if (! in_array($chapter, $splitChapters, true)) {
                $segments[] = [$chapter, 1, self::LAST_VERSE, $chapter > 10 && $chapter < 146 ? $chapter + 1 : $chapter, 0];
            }
        }
        if ($this->numberingSchemeService->usesVulgataNumbering($from->abbrev)) {
            return $segments;
        }

        return array_map(
            static fn (array $segment): array => [$segment[3], $segment[1] + $segment[4], $segment[2] + $segment[4], $segment[0], -$segment[4]],
            $segments
        );
    }

    /**
     * @param  list<array{int, int, int, int, int}>  $segments
     */
    private function convertBookRef(BookRef $bookRef, array $segments): BookRef
    {
        $segmentCounts = array_count_values(array_column($segments, 3));
        /** @var array<int, list<array{int, int}>> $verseRanges */
        $verseRanges = [];
        /** @var array<int, array<int, true>> $wholeSegments */
        $wholeSegments = [];
        foreach ($bookRef->chapterRanges as $chapterRange) {
            foreach ($chapterRange->getIncludedChapters() as $chapter) {
                foreach ($this->verseRanges($chapterRange, $chapter) as [$first, $last]) {
                    foreach ($segments as $index => [$fromChapter, $firstVerse, $lastVerse, $toChapter, $offset]) {
                        $from = max($first, $firstVerse);
                        $to = min($last, $lastVerse);
                        if ($fromChapter !== $chapter || $from > $to) {
                            continue;
                        }
                        $verseRanges[$toChapter][] = [$from + $offset, $to + $offset];
                        if ($from === $firstVerse && $to === $lastVerse || $to === self::LAST_VERSE) {
                            $wholeSegments[$toChapter][$index] = true;
                        }
                    }
                }
            }
        }

        if ($verseRanges === []) {
            return $bookRef;
        }

        $converted = new BookRef($bookRef->bookId);
        foreach ($verseRanges as $chapter => $ranges) {
            $chapterRef = new ChapterRef($chapter);
            if (count($wholeSegments[$chapter] ?? []) < $segmentCounts[$chapter]) {
                foreach ($ranges as [$from, $to]) {
                    $chapterRef->addVerseRange(new VerseRange(new VerseRef($from), $from === $to ? null : new VerseRef($to)));
                }
            }
            $converted->addChapterRange(new ChapterRange($chapterRef));
        }

        return $converted;
    }

    /**
     * The verses of a chapter within the range.
     *
     * @return list<array{int, int}>
     */
    private function verseRanges(ChapterRange $chapterRange, int $chapter): array
    {
        $isFirst = $chapter === $chapterRange->chapterRef->chapterId;
        $isLast = $chapterRange->untilChapterRef === null || $chapter === $chapterRange->untilChapterRef->chapterId;
        $verseRanges = match (true) {
            $isFirst => $chapterRange->chapterRef->verseRanges,
            $isLast => $chapterRange->untilChapterRef->verseRanges,
            default => [],
        };
        if ($verseRanges === []) {
            return [[1, self::LAST_VERSE]];
        }

        $ranges = [];
        foreach ($verseRanges as $verseRange) {
            $first = $verseRange->verseRef->verseId ?? 1;
            $ranges[] = [$first, $verseRange->untilVerseRef->verseId ?? $first];
        }
        if ($isFirst && ! $isLast) {
            $ranges[count($ranges) - 1][1] = self::LAST_VERSE;
        }

        return $ranges;
    }
}
