<?php

namespace SzentirasHu\Service\MarginNote;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Http\Controllers\Display\VerseParsers\VerseData;
use SzentirasHu\Http\Controllers\Display\VerseParsers\VersePartType;
use SzentirasHu\Models\MarginNote;
use SzentirasHu\Service\FamousPassage\PericopePageService;
use SzentirasHu\Service\Reference\NumberingSchemeService;
use SzentirasHu\Service\VerseContainer;

/**
 * Finds the notes that belong beside the displayed text, in any translation. Where the phrase of
 * a note does not stand in the translation, the note belongs to its verse only.
 *
 * @phpstan-type DisplayedNote array{elementId: string, anchor: string, note: MarginNote, quotation: array{text: string, reference: string, url: string|null}|null}
 */
class MarginNoteService
{
    public function __construct(
        protected PericopePageService $pericopePageService,
        protected NumberingSchemeService $numberingSchemeService,
    ) {}

    /**
     * The notes of every container that has any, and the links that take the place of their
     * phrases: "gepi" id of the verse => phrase => link.
     *
     * @param VerseContainer[] $verseContainers
     * @return array<int, array{notes: list<DisplayedNote>, links: array<string, array<string, string>>}>
     */
    public function forContainers(array $verseContainers, Translation $translation): array
    {
        $vulgate = $this->numberingSchemeService->usesVulgataNumbering($translation->abbrev);
        $displayed = [];
        foreach (array_values($verseContainers) as $index => $verseContainer) {
            $usxCode = $verseContainer->book->usx_code;
            $verses = [];
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $chapter = $vulgate
                    ? $this->numberingSchemeService->defaultChapterOf($usxCode, (int) $verse->chapter)
                    : (int) $verse->chapter;
                $verses["{$chapter},".(int) $verse->numv] ??= $verse;
            }
            $notes = $this->notesOf($usxCode, array_values(array_unique(array_map('intval', array_keys($verses)))));

            $entry = ['notes' => [], 'links' => []];
            foreach ($notes as $note) {
                $verse = $verses["{$note->chapter},{$note->verse}"] ?? null;
                if ($verse === null) {
                    continue;
                }
                $gepi = (string) $verse->gepi;
                $elementId = "szeljegyzet-{$index}-{$note->id}";
                $isLinked = ! isset($entry['links'][$gepi][$note->phrase]) && $this->occurrences($verse, $note->phrase) === 1;
                if ($isLinked) {
                    $entry['links'][$gepi][$note->phrase] = '<a class="margin-note-link" href="#'.$elementId.'">'.$note->phrase.'</a>';
                }
                $entry['notes'][] = [
                    'elementId' => $elementId,
                    'anchor' => "v_{$gepi}",
                    'note' => $note,
                    'quotation' => $this->quotation($note),
                ];
            }
            if ($entry['notes'] !== []) {
                $displayed[$index] = $entry;
            }
        }

        return $displayed;
    }

    /**
     * @param list<int> $chapters
     * @return Collection<int, MarginNote>
     */
    private function notesOf(string $usxCode, array $chapters): Collection
    {
        return MarginNote::query()
            ->where('usx_code', $usxCode)
            ->whereIn('chapter', $chapters)
            ->with('picture')
            ->orderBy('chapter')
            ->orderBy('verse')
            ->orderBy('position')
            ->get()
            ->toBase();
    }

    private function occurrences(VerseData $verse, string $phrase): int
    {
        $count = 0;
        foreach ($verse->verseParts as $versePart) {
            if ($versePart->type !== VersePartType::HEADING) {
                $count += substr_count($versePart->content, $phrase);
            }
        }

        return $count;
    }

    /**
     * @return array{text: string, reference: string, url: string|null}|null
     */
    private function quotation(MarginNote $note): ?array
    {
        if ($note->catechism !== null) {
            return [
                'text' => $this->pericopePageService->withQuotationMarks((string) $note->excerpt),
                'reference' => "Katekizmus {$note->catechism}",
                'url' => null,
            ];
        }

        return $this->pericopePageService->quotation($note->reference, $note->excerpt);
    }
}
