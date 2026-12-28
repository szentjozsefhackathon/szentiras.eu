<?php

namespace SzentirasHu\Service\Hebrew;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use SzentirasHu\Data\Repository\TranslationRepository;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\VerseAnalysis\VerseAnalysisSemanticValidator;

/**
 * The Hebrew verses cut into segments with a Hungarian meaning. There is a generated file for every
 * chapter; scripts/generate-hebrew-verse-analysis.py makes them.
 *
 * @phpstan-type Segment array{wordIndexes: list<int>, meaning: string, alternatives?: list<string>}
 */
class HebrewVerseAnalysisService
{
    private const DIRECTORY = 'hebrew/verse-analysis/WLC/hu/v1';

    public function __construct(
        protected HebrewTextService $hebrewTextService,
        protected HebrewMorphologyService $morphologyService,
        protected TranslationRepository $translationRepository,
        protected VerseAnalysisSemanticValidator $validator,
    ) {}

    /**
     * What the model needs for the chapter, in parts of about `$wordLimit` words.
     *
     * @param  list<string>  $translationAbbrevs
     * @return list<array<string, mixed>>
     */
    public function export(string $usxCode, int $chapter, int $wordLimit, array $translationAbbrevs): array
    {
        $translations = $this->translationRepository->getAll()
            ->whereIn('abbrev', $translationAbbrevs)
            ->mapWithKeys(fn ($translation): array => [
                $translation->abbrev => $this->hebrewTextService->getTranslatedChapter($translation, $usxCode, $chapter),
            ]);

        $parts = [];
        $part = [];
        $wordCount = 0;
        foreach ($this->verses($usxCode, $chapter) as $verse) {
            if ($part !== [] && $wordCount + count($verse->words) > $wordLimit) {
                $parts[] = $part;
                $part = [];
                $wordCount = 0;
            }
            $part[] = $verse;
            $wordCount += count($verse->words);
        }
        $parts[] = $part;

        return array_map(fn (array $verses): array => $this->describePart($verses, $translations), $parts);
    }

    /**
     * Checks the segments of a whole chapter and saves them.
     *
     * @param  array<string, mixed>  $semantic
     * @return string The path of the file on the local disk
     */
    public function store(string $usxCode, int $chapter, array $semantic, string $createdBy): string
    {
        $verses = $this->verses($usxCode, $chapter);
        $source = ['verses' => $verses->map(fn (HebrewVerse $verse): array => ['verse' => $verse->verse, 'words' => $verse->words])->all()];
        $path = $this->path($usxCode, $chapter);

        Storage::disk('local')->put($path, json_encode([
            'usxCode' => $usxCode,
            'chapter' => $chapter,
            'sourceHash' => $this->sourceHash($verses),
            'createdBy' => $createdBy,
            'createdAt' => now()->toDateString(),
            ...$this->validator->validate($source, $semantic),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $path;
    }

    /**
     * The segments by verse number; none if the chapter has no analysis or the text has changed since.
     *
     * @param  Collection<int, HebrewVerse>  $verses  The whole chapter
     * @return array<int, list<Segment>>
     */
    public function forChapter(string $usxCode, int $chapter, Collection $verses): array
    {
        $analysis = Storage::disk('local')->json($this->path($usxCode, $chapter));
        if ($analysis === null || $analysis['sourceHash'] !== $this->sourceHash($verses)) {
            return [];
        }

        return array_column($analysis['verses'], 'segments', 'verse');
    }

    /**
     * @return Collection<int, HebrewVerse>
     */
    private function verses(string $usxCode, int $chapter): Collection
    {
        $verses = HebrewVerse::query()->where('usx_code', $usxCode)->where('chapter', $chapter)->orderBy('verse')->get();
        if ($verses->isEmpty()) {
            throw new InvalidArgumentException("There is no Hebrew text for {$usxCode} {$chapter}.");
        }

        return $verses;
    }

    /**
     * @param  list<HebrewVerse>  $verses
     * @param  Collection<string, array<int, array{verse: int, text: string}>>  $translations
     * @return array<string, mixed>
     */
    private function describePart(array $verses, Collection $translations): array
    {
        $words = collect($verses)->flatMap(fn (HebrewVerse $verse): array => $verse->words);
        $strongNumbers = $words->map(fn (array $word): ?string => HebrewVerse::strongNumber($word['lemma']))->filter()->unique();

        return [
            'dictionary' => HebrewWord::query()->with('meanings')->whereIn('strong', $strongNumbers)->get()
                ->mapWithKeys(fn (HebrewWord $word): array => ["H{$word->strong}" => [
                    'lemma' => $word->lemma,
                    'meanings' => $word->meanings->pluck('meaning')->all() ?: [$word->gloss],
                ]])->all(),
            'morphology' => $words->pluck('morph')->unique()
                ->mapWithKeys(fn (string $code): array => [$code => implode(' + ', $this->morphologyService->describe($code))])->all(),
            'verses' => array_map(fn (HebrewVerse $verse): array => [
                'verse' => $verse->verse,
                'words' => array_map(static function (array $word): array {
                    $strong = HebrewVerse::strongNumber($word['lemma']);

                    return [
                        HebrewNormalizer::withoutAccents($word['text']),
                        $strong === null ? null : "H{$strong}",
                        $word['morph'],
                        ...(isset($word['reading']) ? [$word['reading']] : []),
                    ];
                }, $verse->words),
                'translations' => $translations->map(fn (array $chapter): ?string => $chapter[$verse->verse]['text'] ?? null)->filter()->all(),
            ], $verses),
        ];
    }

    /**
     * @param  Collection<int, HebrewVerse>  $verses
     */
    private function sourceHash(Collection $verses): string
    {
        return hash('sha256', $verses->map(
            fn (HebrewVerse $verse): string => $verse->verse.' '.implode(' ', array_column($verse->words, 'text'))
        )->implode("\n"));
    }

    private function path(string $usxCode, int $chapter): string
    {
        return self::DIRECTORY."/{$usxCode}_{$chapter}.json";
    }
}
