<?php

namespace SzentirasHu\Service\Sitemap;

use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Service\Hebrew\HebrewTextService;
use SzentirasHu\Service\Kaldi1626\Kaldi1626TextService;
use SzentirasHu\Service\Text\BookService;

class SitemapGenerator
{
    /**
     * The GNT (Greek) translation has no books of its own; it reuses the book
     * list of this template translation, matching GreekTextController.
     */
    private const GNT_TEMPLATE_TRANSLATION_ID = 7;

    /**
     * Static, crawlable landing pages with no model-derived parameters.
     *
     * @var list<string>
     */
    private const STATIC_PAGES = [
        '/',
        '/info',
        '/impresszum',
        '/informaciok',
        '/utmutatok',
        '/rolunk',
        '/kereses',
        '/ai-search',
        '/forditasok',
        '/gorog-szotar',
        '/tervek',
        '/tools',
        '/tools/memorygame',
        '/tools/guessbook',
        '/tools/memory-game-play',
        '/tools/guess-word',
        '/tools/verse-scramble',
        '/tools/word-from-next-verse',
        '/contact',
    ];

    public function __construct(
        protected TranslationRepository $translationRepository,
        protected BookService $bookService,
        protected HebrewTextService $hebrewTextService,
        protected Kaldi1626TextService $kaldi1626TextService,
    ) {
    }

    public function generate(): string
    {
        $locations = self::STATIC_PAGES;

        foreach ($this->translationRepository->getAll() as $translation) {
            $locations[] = "/{$translation->abbrev}";
            foreach ($this->booksFor($translation) as $book) {
                foreach ($this->chaptersFor($translation, $book) as $chapter) {
                    $locations[] = "/{$translation->abbrev}/{$book->abbrev}{$chapter}";
                }
            }
        }

        if (config('hebrew.enabled')) {
            array_push($locations, ...$this->hebrewLocations());
        }
        if (config('kaldi1626.enabled')) {
            array_push($locations, ...$this->kaldi1626Locations());
        }

        $urls = '';
        foreach ($locations as $location) {
            $urls .= '  <url><loc>' . htmlspecialchars($this->absoluteUrl($location), ENT_XML1) . "</loc></url>\n";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . $urls
            . '</urlset>' . "\n";
    }

    /**
     * @return list<string>
     */
    private function hebrewLocations(): array
    {
        $locations = ['/WLC', '/heber-szotar', '/heber-olvasas'];
        foreach ($this->hebrewTextService->getBooks() as $book) {
            foreach ($this->hebrewTextService->getChapters($book->usx_code) as $chapter) {
                $locations[] = "/WLC/{$book->abbrev}{$chapter}";
            }
        }

        return $locations;
    }

    /**
     * @return list<string>
     */
    private function kaldi1626Locations(): array
    {
        $locations = ['/kaldi-1626'];
        foreach ($this->kaldi1626TextService->getBooks() as $book) {
            foreach ($this->kaldi1626TextService->getChapters($book->usx_code) as $chapter) {
                $locations[] = "/kaldi-1626/{$book->abbrev}{$chapter}";
            }
        }

        return $locations;
    }

    /**
     * The books to list for a translation. GNT stores no books of its own, so
     * it borrows the template translation's books (same as GreekTextController).
     *
     * @return iterable<Book>
     */
    private function booksFor(Translation $translation): iterable
    {
        if ($translation->abbrev === 'GNT') {
            $template = $this->translationRepository->getById(self::GNT_TEMPLATE_TRANSLATION_ID);

            return $this->bookService->getBooksForTranslation($template);
        }

        return $this->translationRepository->getBooks($translation);
    }

    /**
     * The chapter numbers that have text for a given book. The GNT (Greek)
     * translation stores its text in the greek_verses table rather than verses,
     * so it needs a dedicated lookup.
     *
     * @return int[]
     */
    private function chaptersFor(Translation $translation, Book $book): array
    {
        if ($translation->abbrev === 'GNT') {
            return GreekVerse::where('usx_code', $book->usx_code)
                ->distinct()
                ->orderBy('chapter')
                ->pluck('chapter')
                ->map(fn ($chapter) => (int) $chapter)
                ->all();
        }

        $chapterCount = (int) $this->bookService->getChapterCount($book, $translation);

        return $chapterCount > 0 ? range(1, $chapterCount) : [];
    }

    /**
     * Build a spec-compliant absolute URL, percent-encoding non-ASCII path
     * segments (e.g. book abbreviations like "Szám").
     */
    private function absoluteUrl(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return url('/' . $encoded);
    }
}
