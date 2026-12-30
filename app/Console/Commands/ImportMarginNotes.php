<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;
use SzentirasHu\Data\Enum\MarginNoteSide;
use SzentirasHu\Models\MarginNote;
use SzentirasHu\Service\FamousPassage\ChapterPageCache;
use SzentirasHu\Service\FamousPassage\FamousPassageService;
use SzentirasHu\Service\FamousPassage\PericopePageService;
use SzentirasHu\Service\FamousPassage\PictureImporter;

/**
 * Sets the pictures and quotations beside the text from resources/data/margin-notes: every file
 * is one chapter (MRK-1.json) with its "reference", its "notes" and the captions of its new
 * "pictures". A note can also use a picture of the pericope pages by its slug.
 *
 * A chapter is imported as a whole, and only if everything it quotes from the Bible is in the
 * default translation word for word.
 */
class ImportMarginNotes extends Command
{
    protected $signature = 'szentiras:import-margin-notes
        {chapters?* : File names without extension (MRK-1); only these chapters}
        {--directory= : Folder of the JSON files instead of resources/data/margin-notes}
        {--disk=local : Disk that holds the picture files}';

    protected $description = 'Set the pictures and quotations beside the text from the data files.';

    public function __construct(
        protected PictureImporter $pictureImporter,
        protected PericopePageService $pericopePageService,
        protected FamousPassageService $famousPassageService,
        protected ChapterPageCache $chapterPageCache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $directory = $this->option('directory') ?? resource_path('data/margin-notes');
        try {
            $sharedPictures = $this->read(resource_path('data/pericope-pages/pictures.json'));
            $chapters = [];
            foreach (File::glob("{$directory}/*.json") as $file) {
                $name = basename($file, '.json');
                if ($this->argument('chapters') === [] || in_array($name, $this->argument('chapters'), true)) {
                    $chapters[$name] = $this->read($file);
                }
            }
        } catch (JsonException $exception) {
            $this->error("Hibás adatfájl: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $failed = false;
        foreach (array_diff($this->argument('chapters'), array_keys($chapters)) as $name) {
            $this->error("{$name}: nincs ilyen adatfájl.");
            $failed = true;
        }

        $importedBooks = [];
        foreach ($chapters as $name => $chapter) {
            $this->pictureImporter->start([...$sharedPictures, ...$chapter['pictures'] ?? []], $this->option('disk'));
            $problems = $this->problems($chapter);
            if ($problems !== []) {
                $this->error("{$name}: kihagyva.");
                array_map(fn (string $problem) => $this->line("  - {$problem}"), $problems);
                $failed = true;

                continue;
            }
            $importedBooks[] = $this->import($chapter);
            $this->info("{$name}: ".count($chapter['notes']).' széljegyzet.');
        }
        if ($importedBooks !== []) {
            $this->chapterPageCache->purge($importedBooks);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array<string, mixed> $chapter
     * @return string USX code of the book
     */
    private function import(array $chapter): string
    {
        $place = (array) $this->famousPassageService->locate($chapter['reference']);
        $key = ['usx_code' => $place['usx_code'], 'chapter' => $place['chapter_from']];
        DB::transaction(function () use ($chapter, $key): void {
            MarginNote::query()->where($key)->delete();
            foreach ($chapter['notes'] as $position => $note) {
                MarginNote::query()->create([
                    ...$key,
                    ...array_intersect_key($note, array_flip([
                        'verse', 'phrase', 'side', 'priority', 'title', 'caption', 'body', 'source', 'reference', 'catechism', 'excerpt',
                    ])),
                    'position' => $position,
                    'picture_id' => isset($note['picture']) ? $this->pictureImporter->import($note['picture'])->id : null,
                ]);
            }
        });

        return $key['usx_code'];
    }

    /**
     * @param array<string, mixed> $chapter
     * @return list<string>
     */
    private function problems(array $chapter): array
    {
        $place = is_string($chapter['reference'] ?? null) ? $this->famousPassageService->locate($chapter['reference']) : null;
        if ($place === null || $place['chapter_from'] !== $place['chapter_to']) {
            return ['A "reference" nem egy fejezet.'];
        }
        if (! is_array($chapter['notes'] ?? null)) {
            return ['Hiányzik: notes.'];
        }

        $problems = [];
        foreach ($chapter['notes'] as $note) {
            if (! $this->isComplete($note)) {
                $problems[] = 'Hiányos széljegyzet: '.json_encode($note, JSON_UNESCAPED_UNICODE);

                continue;
            }
            $label = "{$note['verse']}. vers, {$note['title']}";
            if (! $this->pericopePageService->hasPhrase($chapter['reference'], $place['chapter_from'], $note['verse'], $note['phrase'])) {
                $problems[] = "{$label}: a kifejezés nincs a versben ({$note['phrase']}).";
            }
            if (isset($note['reference']) && ! $this->pericopePageService->canQuote($note['reference'], $note['excerpt'] ?? null)) {
                $problems[] = "{$label}: az idézet nincs szó szerint a szövegben ({$note['reference']}).";
            }
            if (isset($note['picture']) && ! $this->pictureImporter->exists($note['picture'])) {
                $problems[] = "{$label}: hiányzó kép vagy képadat ({$note['picture']}).";
            }
        }

        return $problems;
    }

    /**
     * A note shows a picture with its caption, or it quotes.
     *
     * @param array<string, mixed> $note
     */
    private function isComplete(array $note): bool
    {
        return is_int($note['verse'] ?? null)
            && is_int($note['priority'] ?? null)
            && ($note['phrase'] ?? '') !== ''
            && ($note['title'] ?? '') !== ''
            && MarginNoteSide::tryFrom($note['side'] ?? '') !== null
            && (isset($note['picture'], $note['caption']) || isset($note['reference']) || isset($note['catechism'], $note['excerpt']));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    private function read(string $file): array
    {
        try {
            return (array) json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new JsonException(basename($file).": {$exception->getMessage()}", previous: $exception);
        }
    }
}
