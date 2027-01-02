<?php

namespace SzentirasHu\Http\Controllers\Display;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use SzentirasHu\Data\BookCommonNames;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\UsxCodes;
use SzentirasHu\Http\Controllers\Controller;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Service\Kaldi1626\Kaldi1626PageService;
use SzentirasHu\Service\Kaldi1626\Kaldi1626TextService;
use SzentirasHu\Service\Reference\BookRef;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ParsingException;
use SzentirasHu\Service\Text\TranslationService;

class Kaldi1626Controller extends Controller
{
    /** The value of the "compare" parameter that shows the photographs of the book. */
    private const COMPARE_PAGES = 'oldalkep';

    /** Pages shown on the landing page; the focus is the height of the part shown, in percent. */
    private const OPENING_PAGES = [
        'MAT' => ['reference' => 'Mt1', 'number' => 901, 'focus' => 9, 'title' => 'Máté evangéliumának kezdete'],
        'LUK' => ['reference' => 'Lk2', 'number' => 953, 'focus' => 6, 'title' => 'Jézus születése Lukácsnál'],
        'JHN' => ['reference' => 'Jn1', 'number' => 984, 'focus' => 42, 'title' => 'János evangéliumának kezdete'],
    ];

    public function __construct(
        protected Kaldi1626TextService $textService,
        protected Kaldi1626PageService $pageService,
        protected TranslationService $translationService,
    ) {}

    public function show(Request $request, ?string $reference = null): View
    {
        $books = $this->textService->getBooks();
        abort_unless(Kaldi1626Verse::query()->exists(), 404);

        if ($reference === null) {
            return view('kaldi1626.landing', [
                'books' => $books,
                'openingVerse' => Kaldi1626Verse::query()->firstWhere(['usx_code' => 'JHN', 'chapter' => 1, 'verse' => 1]),
                'openingPages' => array_intersect_key(self::OPENING_PAGES, $books->keyBy('usx_code')->all()),
                'pagesParameter' => self::COMPARE_PAGES,
                'teaser' => 'A Káldi-Biblia online: Káldi György bibliafordításának első kiadása (Bécs, 1626). Az újszövetségi rész betűhű átírásban és mai helyesírással, a Káldi–Tárkányi, a KNB és a SZIT fordítással párhuzamosan.',
            ]);
        }

        $bookRef = $this->parseReference($reference);
        /** @var Book|null $book */
        $book = $books->firstWhere('usx_code', UsxCodes::getUsxFromBookAbbrevAndTranslation($bookRef->bookId ?? $reference));
        abort_if($book === null, 404);

        $chapters = $this->textService->getChapters($book->usx_code);
        $position = $chapters->search((int) ($bookRef?->chapterRanges[0]?->chapterRef->chapterId ?? $chapters->first()));
        abort_if($position === false, 404);
        $currentChapter = $chapters[$position];

        $compareTranslations = $this->textService->getCompareTranslations();
        $compareTranslation = $compareTranslations->firstWhere('abbrev', $request->query('compare'));
        $heading = "{$book->name} {$currentChapter}. fejezet – Káldi György, 1626";

        $verses = Kaldi1626Verse::query()
            ->where('usx_code', $book->usx_code)
            ->where('chapter', $currentChapter)
            ->orderBy('verse')
            ->get();
        $hasPages = $this->pageService->hasPages($book->usx_code);
        $showsPages = $hasPages && $request->query('compare') === self::COMPARE_PAGES;

        return view('kaldi1626.chapter', [
            'heading' => $heading,
            'pageTitle' => BookCommonNames::leadingName($book)." {$currentChapter}. fejezet – Káldi-Biblia, 1626",
            'books' => $books,
            'book' => $book,
            'chapters' => $chapters,
            'currentChapter' => $currentChapter,
            'previousChapter' => $chapters->get($position - 1),
            'nextChapter' => $chapters->get($position + 1),
            'verses' => $verses,
            'hasPages' => $hasPages,
            'pages' => $showsPages ? $this->pageService->groupByPage($verses) : [],
            'pagesParameter' => self::COMPARE_PAGES,
            'compareTranslations' => $compareTranslations,
            'compareTranslation' => $compareTranslation,
            'translatedVerses' => $compareTranslation === null
                ? []
                : $this->textService->getTranslatedChapter($compareTranslation, $book->usx_code, $currentChapter),
            'teaser' => "{$heading}: az első kiadás betűhű szövege, mai helyesírással és későbbi fordításokkal párhuzamosan is.",
        ]);
    }

    private function parseReference(string $reference): ?BookRef
    {
        try {
            return CanonicalReference::fromString($reference, $this->translationService->getDefaultTranslation()->id)->bookRefs[0] ?? null;
        } catch (ParsingException) {
            return null;
        }
    }
}
