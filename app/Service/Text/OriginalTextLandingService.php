<?php

namespace SzentirasHu\Service\Text;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Service\Reference\CanonicalReference;

/**
 * What the opening pages of the Greek and the Hebrew text have in common.
 */
class OriginalTextLandingService
{
    public function __construct(
        protected TranslationService $translationService,
        protected BookService $bookService,
        protected TextService $textService,
    ) {}

    /**
     * The well-known passages, limited to the books that have a text.
     *
     * @param  iterable<Book>  $books
     * @param  list<array{usx: string, place: string, title: string}>  $passages
     * @return list<array{title: string, reference: string}>
     */
    public function knownPassages(iterable $books, array $passages): array
    {
        $abbrevs = (new Collection($books))->pluck('abbrev', 'usx_code');

        return collect($passages)
            ->filter(static fn (array $passage): bool => $abbrevs->has($passage['usx']))
            ->map(static fn (array $passage): array => [
                'title' => $passage['title'],
                'reference' => $abbrevs[$passage['usx']].$passage['place'],
            ])
            ->values()
            ->all();
    }

    /**
     * The first verse of a book in the default translation, null if the translation has no such text.
     *
     * @return array{text: string, abbrev: string}|null
     */
    public function firstVerseTranslation(string $usxCode): ?array
    {
        $translation = $this->translationService->getDefaultTranslation();
        $book = $this->bookService->getBooksForTranslation($translation)->firstWhere('usx_code', $usxCode);
        if ($book === null) {
            return null;
        }

        $reference = CanonicalReference::fromString("{$book->abbrev} 1,1", $translation->id);
        $text = trim(strip_tags($this->textService->getPureText($reference, $translation, 'none')));

        return $text === '' ? null : ['text' => $text, 'abbrev' => $translation->abbrev];
    }
}
