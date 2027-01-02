<?php

namespace SzentirasHu\Service\FamousPassage;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Enum\PassageNoteKind;
use SzentirasHu\Data\Enum\ScenePlacement;
use SzentirasHu\Data\Repository\BookRepository;
use SzentirasHu\Http\Controllers\Display\VerseParsers\VersePartType;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\PassageNote;
use SzentirasHu\Models\PassageScene;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\ChapterRange;
use SzentirasHu\Service\Reference\NumberingSchemeService;
use SzentirasHu\Service\Reference\ReferenceService;
use SzentirasHu\Service\Text\TranslationService;
use SzentirasHu\Service\VerseContainer;

/**
 * Builds the picture page of a passage: scenes, the text with its phrases linked to the notes,
 * and the notes. Everything quoted from the Bible is read from the default translation, so a
 * page never shows a quotation that differs from the text of the site.
 */
class PericopePageService
{
    public function __construct(
        protected FamousPassageService $famousPassageService,
        protected TranslationService $translationService,
        protected ReferenceService $referenceService,
        protected NumberingSchemeService $numberingSchemeService,
        protected BookRepository $bookRepository,
    ) {}

    /**
     * Every public picture page in the order of the Bible, with the pictures of its scenes.
     *
     * @return Collection<int, FamousPassage>
     */
    public function publicPages(): Collection
    {
        $bookOrder = $this->bookRepository
            ->getBooksByTranslation($this->translationService->getDefaultTranslation()->id)
            ->pluck('order', 'usx_code');

        return FamousPassage::query()
            ->illustrated()
            ->with('scenes.picture')
            ->get()
            ->sort(fn (FamousPassage $first, FamousPassage $second): int => ($bookOrder[$first->usx_code] ?? PHP_INT_MAX) <=> ($bookOrder[$second->usx_code] ?? PHP_INT_MAX)
                ?: strnatcmp($first->reference, $second->reference))
            ->values()
            ->toBase();
    }

    /**
     * Other pages to go on with: the overlapping ones first, then those of the same book, the nearest chapter first.
     *
     * @param Collection<int, FamousPassage> $overlapping
     * @return Collection<int, FamousPassage>
     */
    public function pagesToGoOnWith(FamousPassage $passage, Collection $overlapping, int $limit = 3): Collection
    {
        $sameBook = $this->publicPages()
            ->filter(fn (FamousPassage $other): bool => $other->usx_code === $passage->usx_code && $other->id !== $passage->id)
            ->sortBy(fn (FamousPassage $other): int => max(0, $other->chapter_from - $passage->chapter_to, $passage->chapter_from - $other->chapter_to));

        return $overlapping->concat($sameBook)->unique('id')->take($limit)->values();
    }

    /**
     * The public picture page of exactly this reference, given in any translation's notation.
     */
    public function findExact(CanonicalReference $reference, Translation $translation): ?FamousPassage
    {
        $defaultReference = $this->toDefault($reference, $translation);
        if (count($defaultReference->bookRefs) !== 1) {
            return null;
        }

        return $this->findByReference($defaultReference->toString());
    }

    /**
     * The same for a reference written in the default translation's notation.
     */
    public function findByReference(string $reference, bool $onlyPublic = true): ?FamousPassage
    {
        $normalizedReference = $this->normalize($reference);

        return $this->illustratedPassages($onlyPublic)->first(
            fn (FamousPassage $passage): bool => $this->normalize($passage->reference) === $normalizedReference
        );
    }

    /**
     * Public picture pages that share at least one verse with the displayed text, in text order.
     *
     * @param VerseContainer[] $verseContainers
     * @return Collection<int, FamousPassage>
     */
    public function findOverlapping(array $verseContainers, Translation $translation): Collection
    {
        $passages = [];
        foreach ($this->pagesByFirstVerse($verseContainers, $translation) as $pagesByVerse) {
            array_push($passages, ...array_merge(...array_values($pagesByVerse)));
        }

        return collect($passages);
    }

    /**
     * The same, at the first displayed verse of each passage: container index, then the "gepi" id of the verse.
     *
     * @param VerseContainer[] $verseContainers
     * @return array<int, array<string, list<FamousPassage>>>
     */
    public function pagesByFirstVerse(array $verseContainers, Translation $translation): array
    {
        $passages = $this->illustratedPassages();
        $vulgate = $this->numberingSchemeService->usesVulgataNumbering($translation->abbrev);
        $pages = [];
        foreach (array_values($verseContainers) as $index => $verseContainer) {
            $usxCode = $verseContainer->book->usx_code;
            if (! $passages->contains('usx_code', $usxCode)) {
                continue;
            }
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $chapter = (int) $verse->chapter;
                $defaultChapter = $vulgate ? $this->numberingSchemeService->defaultChapterOf($usxCode, $chapter) : $chapter;
                [$starting, $passages] = $passages->partition(
                    fn (FamousPassage $passage): bool => $passage->usx_code === $usxCode && $this->covers($passage, $defaultChapter, (int) $verse->numv)
                );
                if ($starting->isNotEmpty()) {
                    $pages[$index][(string) $verse->gepi] = $starting->values()->all();
                }
            }
        }

        return $pages;
    }

    /**
     * @return array{
     *     before: list<array<string, mixed>>,
     *     after: list<array<string, mixed>>,
     *     blocks: list<array{type: string, html: string}>,
     *     notes: list<array<string, mixed>>,
     *     related: Collection<int, FamousPassage>,
     *     sharePicture: Picture|null,
     * }
     */
    public function build(FamousPassage $passage): array
    {
        $translation = $this->translationService->getDefaultTranslation();
        $passage->loadMissing(['scenes.picture', 'notes.picture']);
        $verseContainers = $this->famousPassageService->verses($passage, $translation);
        $related = $this->findOverlapping($verseContainers, $translation)
            ->reject(fn (FamousPassage $other): bool => $other->id === $passage->id)
            ->values();
        $notes = $this->notesOf($passage, $related);
        [$blocks, $linkedNotes] = $this->textBlocks($verseContainers, $notes);

        $scenes = $passage->scenes->groupBy(fn (PassageScene $scene): string => $scene->placement->value);
        $scenesOf = fn (ScenePlacement $placement): array => ($scenes->get($placement->value) ?? collect())
            ->map(fn (PassageScene $scene): array => $this->sceneData($scene))
            ->values()
            ->all();

        return [
            'before' => $scenesOf(ScenePlacement::BeforeText),
            'after' => $scenesOf(ScenePlacement::AfterText),
            'blocks' => $blocks,
            'notes' => $linkedNotes,
            'related' => $related,
            'sharePicture' => $this->sharePicture($passage),
        ];
    }

    /**
     * The picture of link previews: the first scene that has one.
     */
    public function sharePicture(FamousPassage $passage): ?Picture
    {
        $passage->loadMissing('scenes.picture');

        return $passage->scenes->pluck('picture')->filter()->first();
    }

    /**
     * Replaces the scenes and notes of the passage's picture page.
     *
     * @param list<array<string, mixed>> $scenes attributes of PassageScene
     * @param list<array<string, mixed>> $notes attributes of PassageNote
     */
    public function replaceContent(FamousPassage $passage, array $scenes, array $notes): void
    {
        DB::transaction(function () use ($passage, $scenes, $notes): void {
            $passage->scenes()->delete();
            $passage->notes()->delete();
            foreach ($scenes as $position => $scene) {
                $passage->scenes()->create([...$scene, 'position' => $position]);
            }
            foreach ($notes as $position => $note) {
                $passage->notes()->create([...$note, 'position' => $position]);
            }
        });
    }

    /**
     * Whether the text can be quoted word for word: the excerpt occurs in the reference's text.
     */
    public function canQuote(string $reference, ?string $excerpt): bool
    {
        $text = $this->famousPassageService->quotedText($reference);

        return $text !== null && ($excerpt === null || str_contains($text, trim($excerpt)));
    }

    /**
     * Whether a note's phrase occurs in the verse, within one line, where it can be linked.
     */
    public function hasPhrase(string $reference, int $chapter, int $verse, string $phrase): bool
    {
        $passage = new FamousPassage(['reference' => $reference]);
        foreach ($this->famousPassageService->verses($passage, $this->translationService->getDefaultTranslation()) as $verseContainer) {
            foreach ($verseContainer->getParsedVerses() as $verseData) {
                if ((int) $verseData->chapter !== $chapter || (int) $verseData->numv !== $verse) {
                    continue;
                }
                foreach ($verseData->verseParts as $versePart) {
                    if ($versePart->type !== VersePartType::HEADING && str_contains($versePart->content, $phrase)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * The passage's own notes, and those of the overlapping pericopes on verses it contains too.
     *
     * @param Collection<int, FamousPassage> $related
     * @return Collection<int, PassageNote>
     */
    private function notesOf(FamousPassage $passage, Collection $related): Collection
    {
        $notes = $passage->notes->collect();
        $taken = $notes->map(fn (PassageNote $note): string => $this->noteKey($note))->all();
        foreach ($related as $other) {
            $other->loadMissing('notes.picture');
            foreach ($other->notes as $note) {
                if ($note->verse === null || in_array($this->noteKey($note), $taken, true)
                    || ! $this->covers($passage, (int) $note->chapter, $note->verse)) {
                    continue;
                }
                $notes->push($note);
                $taken[] = $this->noteKey($note);
            }
        }

        return $notes;
    }

    private function noteKey(PassageNote $note): string
    {
        return "{$note->chapter},{$note->verse}:{$note->phrase}";
    }

    /**
     * The text as headings, paragraphs and poems. Phrases that have a note become links to it;
     * the notes are returned in the order of their phrases.
     *
     * @param VerseContainer[] $verseContainers
     * @param Collection<int, PassageNote> $notes
     * @return array{0: list<array{type: string, html: string}>, 1: list<array<string, mixed>>}
     */
    private function textBlocks(array $verseContainers, Collection $notes): array
    {
        $blocks = [];
        $linkedNotes = $notes->filter(fn (PassageNote $note): bool => $note->verse === null)
            ->map(fn (PassageNote $note): array => $this->noteData($note, false))
            ->values()
            ->all();
        $openType = null;

        foreach ($verseContainers as $verseContainer) {
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $verseNotes = $notes->filter(fn (PassageNote $note): bool => $note->verse === (int) $verse->numv
                    && $note->chapter === (int) $verse->chapter);
                $numberWritten = false;
                foreach ($verse->verseParts as $versePart) {
                    if ($versePart->type === VersePartType::HEADING) {
                        $blocks[] = ['type' => 'heading', 'html' => rtrim(trim(strip_tags($versePart->content)), '.')];
                        $openType = null;

                        continue;
                    }

                    [$html, $found] = $this->linkPhrases($versePart->content, $verseNotes);
                    foreach ($found as $note) {
                        $linkedNotes[] = $this->noteData($note, true);
                        $verseNotes = $verseNotes->reject(fn (PassageNote $other): bool => $other->id === $note->id);
                    }

                    $type = $versePart->type === VersePartType::POEM_LINE ? 'poem' : 'paragraph';
                    $html = ($numberWritten ? '' : '<sup>'.e($verse->numv).'</sup>').trim($html);
                    $numberWritten = true;
                    if ($openType === $type) {
                        $blocks[array_key_last($blocks)]['html'] .= ($type === 'poem' ? '<br>' : ' ').$html;
                    } else {
                        $blocks[] = ['type' => $type, 'html' => $html];
                    }
                    $openType = $type === 'paragraph' && ($versePart->newline ?? false) ? null : $type;
                }
                foreach ($verseNotes as $note) {
                    $linkedNotes[] = $this->noteData($note, false);
                }
            }
        }

        return [$blocks, $linkedNotes];
    }

    /**
     * @param Collection<int, PassageNote> $notes
     * @return array{0: string, 1: list<PassageNote>}
     */
    private function linkPhrases(string $content, Collection $notes): array
    {
        $matches = [];
        foreach ($notes as $note) {
            $offset = $note->phrase === null ? false : strpos($content, $note->phrase);
            if ($offset === false) {
                continue;
            }
            $end = $offset + strlen((string) $note->phrase);
            $overlaps = array_filter($matches, fn (array $match): bool => $offset < $match['end'] && $end > $match['offset']);
            if ($overlaps === []) {
                $matches[] = ['offset' => $offset, 'end' => $end, 'note' => $note];
            }
        }
        usort($matches, fn (array $a, array $b): int => $a['offset'] <=> $b['offset']);

        $html = '';
        $position = 0;
        foreach ($matches as $match) {
            $class = $match['note']->kind === PassageNoteKind::Quotation ? 'note-link note-link-quotation' : 'note-link';
            $html .= substr($content, $position, $match['offset'] - $position)
                .'<a class="'.$class.'" href="#jegyzet-'.$match['note']->id.'">'
                .substr($content, $match['offset'], $match['end'] - $match['offset']).'</a>';
            $position = $match['end'];
        }

        return [$html.substr($content, $position), array_column($matches, 'note')];
    }

    /**
     * @return array<string, mixed>
     */
    private function noteData(PassageNote $note, bool $linked): array
    {
        return [
            'id' => $note->id,
            'kind' => $note->kind->value,
            'title' => $note->title,
            'body' => $note->body,
            'source' => $note->source,
            'picture' => $note->picture,
            'quotation' => $this->quotation($note->reference, $note->excerpt),
            'linked' => $linked,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sceneData(PassageScene $scene): array
    {
        return [
            'picture' => $scene->picture,
            'side' => $scene->text_side->value,
            'heading' => $scene->heading,
            'body' => $scene->body,
            'quotation' => $this->quotation($scene->reference, $scene->excerpt),
        ];
    }

    /**
     * An excerpt that is no longer in the text (the text was corrected) gives way to the whole text.
     *
     * @return array{text: string, reference: string, url: string}|null
     */
    public function quotation(?string $reference, ?string $excerpt): ?array
    {
        $text = $reference === null ? null : $this->famousPassageService->quotedText($reference);
        if ($reference === null || $text === null) {
            return null;
        }
        $excerpt = trim((string) $excerpt);
        $quoted = $excerpt !== '' && str_contains($text, $excerpt) ? $excerpt : $text;

        return [
            'text' => $this->withQuotationMarks($quoted),
            'reference' => $reference,
            'url' => $this->famousPassageService->defaultUrl($reference),
        ];
    }

    /**
     * Speech already has its own marks („Kelj föl…”). A mark whose pair is outside the quoted
     * part is dropped, and text without marks gets them.
     */
    public function withQuotationMarks(string $text): string
    {
        $opening = mb_substr_count($text, '„');
        $closing = mb_substr_count($text, '”');
        if ($closing > $opening && str_ends_with($text, '”')) {
            $text = mb_substr($text, 0, -1);
            $closing--;
        }
        if ($opening > $closing && str_starts_with($text, '„')) {
            $text = mb_substr($text, 1);
            $opening--;
        }

        return $opening + $closing === 0 ? "„{$text}”" : $text;
    }

    /**
     * Whether every displayed verse belongs to the passage ("1Kor 13" and the passage "1Kor 13,1-13").
     */
    public function coversAll(FamousPassage $passage, VerseContainer $verseContainer, Translation $translation): bool
    {
        $usxCode = $verseContainer->book->usx_code;
        $vulgate = $this->numberingSchemeService->usesVulgataNumbering($translation->abbrev);
        foreach ($verseContainer->getParsedVerses() as $verse) {
            $chapter = (int) $verse->chapter;
            $defaultChapter = $vulgate ? $this->numberingSchemeService->defaultChapterOf($usxCode, $chapter) : $chapter;
            if (! $this->covers($passage, $defaultChapter, (int) $verse->numv)) {
                return false;
            }
        }

        return $passage->usx_code === $usxCode;
    }

    private function covers(FamousPassage $passage, int $chapter, int $verse): bool
    {
        if ($chapter < $passage->chapter_from || $chapter > $passage->chapter_to) {
            return false;
        }
        /** @var list<ChapterRange> $chapterRanges */
        $chapterRanges = $this->famousPassageService->parseDefault($passage->reference)->bookRefs[0]->chapterRanges ?? [];
        foreach ($chapterRanges as $chapterRange) {
            if ($chapterRange->hasVerse($chapter, $verse)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, FamousPassage>
     */
    private function illustratedPassages(bool $onlyPublic = true): Collection
    {
        return FamousPassage::query()
            ->when($onlyPublic, fn ($query) => $query->illustrated())
            ->orderBy('usx_code')
            ->orderBy('chapter_from')
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    private function toDefault(CanonicalReference $reference, Translation $translation): CanonicalReference
    {
        if ($this->numberingSchemeService->usesVulgataNumbering($translation->abbrev)) {
            $reference = $this->numberingSchemeService->convertReference($reference, 'vulgata');
        }

        return $this->referenceService->translateReference($reference, $this->translationService->getDefaultTranslation()->id);
    }

    /**
     * The lectionary gives verse parts ("1Sám 3,3b-10.19"), visitors usually do not.
     */
    private function normalize(string $reference): string
    {
        $reference = $this->famousPassageService->parseDefault($reference)?->toString() ?? $reference;

        return (string) preg_replace(['/\s+/', '/(?<=\d)[a-z]+(?=[.;,-]|$)/'], '', $reference);
    }
}
