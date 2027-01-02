<?php

namespace SzentirasHu\Service\Kaldi1626;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Text\BookService;
use SzentirasHu\Service\Text\TextService;
use SzentirasHu\Service\Text\TranslationService;

/**
 * Reads the Káldi Bible of 1626. The text has no books of its own: their names and abbreviations
 * come from the default translation.
 */
class Kaldi1626TextService
{
    public function __construct(
        protected BookService $bookService,
        protected TextService $textService,
        protected TranslationService $translationService,
        protected TranslationRepository $translationRepository,
    ) {}

    /**
     * @return Collection<int, Book>
     */
    public function getBooks(): Collection
    {
        return $this->bookService->getBooksForTranslation($this->translationService->getDefaultTranslation())
            ->whereIn('usx_code', config('kaldi1626.books'))
            ->values();
    }

    /**
     * @return Collection<int, int>
     */
    public function getChapters(string $usxCode): Collection
    {
        return Kaldi1626Verse::query()
            ->where('usx_code', $usxCode)
            ->distinct()
            ->orderBy('chapter')
            ->pluck('chapter');
    }

    /**
     * The page of a chapter, null if there is no such page or the pages are switched off.
     */
    public function chapterUrl(string $usxCode, int $chapter): ?string
    {
        $book = config('kaldi1626.enabled') ? $this->getBooks()->firstWhere('usx_code', $usxCode) : null;
        if ($book === null || ! Kaldi1626Verse::query()->where(['usx_code' => $usxCode, 'chapter' => $chapter])->exists()) {
            return null;
        }

        return route('kaldi1626.show', "{$book->abbrev}{$chapter}");
    }

    /**
     * The translations that can be read beside the text, in the order of the configuration.
     *
     * @return Collection<int, Translation>
     */
    public function getCompareTranslations(): Collection
    {
        $translations = $this->translationRepository->getAll()->keyBy('abbrev');

        return collect(array_keys(config('kaldi1626.versification')))
            ->map(static fn (string $abbrev): ?Translation => $translations->get($abbrev))
            ->filter()
            ->values();
    }

    /**
     * The verses of a chapter in the translation, grouped by the number of their counterparts in 1626.
     *
     * @return array<int, list<array{verse: int, text: string}>>
     */
    public function getTranslatedChapter(Translation $translation, string $usxCode, int $chapter): array
    {
        $book = $this->bookService->getBooksForTranslation($translation)->firstWhere('usx_code', $usxCode);
        if ($book === null) {
            return [];
        }

        $verses = [];
        $reference = CanonicalReference::fromString("{$book->abbrev} {$chapter}", $translation->id);
        foreach ($this->textService->getTranslatedVerses($reference, $translation) as $verseContainer) {
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $number = (int) $verse->numv;
                $originalNumber = $this->toOriginalNumber($translation->abbrev, $usxCode, $chapter, $number);
                $text = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/<[^>]*>/', ' ', $verse->getText('none'))));
                if ($originalNumber !== null && $text !== '') {
                    $verses[$originalNumber][] = ['verse' => $number, 'text' => $text];
                }
            }
        }

        return $verses;
    }

    private function toOriginalNumber(string $translationAbbrev, string $usxCode, int $chapter, int $verse): ?int
    {
        foreach (config("kaldi1626.versification.{$translationAbbrev}")["{$usxCode} {$chapter}"] ?? [] as [$from, $to, $offset]) {
            if ($verse >= $from && $verse <= $to) {
                return $offset === null ? null : $verse + $offset;
            }
        }

        return $verse;
    }
}
