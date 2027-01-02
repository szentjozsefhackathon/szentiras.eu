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
     * The well-known passages, limited to the books that have a text, each with its first verse.
     *
     * @param  iterable<Book>  $books
     * @param  list<array{usx: string, place: string, title: string}>  $passages
     * @param  callable(string, int, int): ?string  $verseText  The original text of a verse by USX code, chapter and verse
     * @return list<array{title: string, reference: string, label: string, opening: ?string}>
     */
    public function knownPassages(iterable $books, array $passages, callable $verseText): array
    {
        $abbrevs = (new Collection($books))->pluck('abbrev', 'usx_code');

        return collect($passages)
            ->filter(static fn (array $passage): bool => $abbrevs->has($passage['usx']))
            ->map(static function (array $passage) use ($abbrevs, $verseText): array {
                [$chapter, $verses] = array_pad(explode(',', $passage['place'], 2), 2, '1');

                return [
                    'title' => $passage['title'],
                    'reference' => $abbrevs[$passage['usx']].$passage['place'],
                    'label' => "{$abbrevs[$passage['usx']]} {$passage['place']}",
                    'opening' => $verseText($passage['usx'], (int) $chapter, (int) $verses),
                ];
            })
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
