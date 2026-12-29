<?php

namespace SzentirasHu\Data\Repository;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Entity\Verse;

interface VerseRepository {

    public function getTranslatedChapterVerses($bookId, $chapters, $types);

    /**
     * @return Collection<Verse>
     */
    public function getLeadVerses($bookId) : Collection;

    /**
     * @param int[] $verseIds
     * @return Verse[]
     */
    public function getVersesInOrder($verseIds);

    public function getMaxChapterByBookUsxCode($usxCode, $translationId);

    /**
     * The first and last chapter of the book, or nulls if it has no text.
     *
     * @return array{int|null, int|null}
     */
    public function getChapterRange(int $bookId): array;

    public function getMaxNumv(Book $book, int $chapter, Translation $translation);

} 