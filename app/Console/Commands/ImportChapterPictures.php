<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;
use SzentirasHu\Data\UsxCodes;
use SzentirasHu\Models\ChapterPicture;
use SzentirasHu\Service\FamousPassage\ChapterPageCache;
use SzentirasHu\Service\FamousPassage\PictureImporter;

/**
 * Sets the pictures of the chapters from resources/data/chapter-pictures: every file is one book
 * (MAT.json) with the captions of its new pictures ("pictures") and the picture of each chapter
 * ("chapters"). A chapter can also use a picture of the pericope pages by its slug.
 *
 * A book is imported as a whole: chapters missing from the file lose their picture.
 */
class ImportChapterPictures extends Command
{
    protected $signature = 'szentiras:import-chapter-pictures
        {books?* : USX codes; only these books}
        {--directory= : Folder of the JSON files instead of resources/data/chapter-pictures}
        {--disk=local : Disk that holds the picture files}';

    protected $description = 'Set the pictures of the chapters from the data files.';

    public function __construct(
        protected PictureImporter $pictureImporter,
        protected ChapterPageCache $chapterPageCache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $directory = $this->option('directory') ?? resource_path('data/chapter-pictures');
        $failed = false;
        $importedBooks = [];
        try {
            $sharedPictures = $this->read(resource_path('data/pericope-pages/pictures.json'));
            $books = [];
            foreach (File::glob("{$directory}/*.json") as $file) {
                $usxCode = basename($file, '.json');
                if ($this->argument('books') === [] || in_array($usxCode, $this->argument('books'), true)) {
                    $books[$usxCode] = $this->read($file);
                }
            }
        } catch (JsonException $exception) {
            $this->error("Hibás adatfájl: {$exception->getMessage()}");

            return self::FAILURE;
        }
        foreach (array_diff($this->argument('books'), array_keys($books)) as $usxCode) {
            $this->error("{$usxCode}: nincs ilyen adatfájl.");
            $failed = true;
        }

        foreach ($books as $usxCode => $book) {
            $this->pictureImporter->start([...$sharedPictures, ...$book['pictures'] ?? []], $this->option('disk'));
            $problems = $this->problems($usxCode, $book);
            if ($problems !== []) {
                $this->error("{$usxCode}: kihagyva.");
                array_map(fn (string $problem) => $this->line("  - {$problem}"), $problems);
                $failed = true;

                continue;
            }
            DB::transaction(function () use ($usxCode, $book): void {
                ChapterPicture::query()->where('usx_code', $usxCode)->whereNotIn('chapter', array_keys($book['chapters']))->delete();
                foreach ($book['chapters'] as $chapter => $slug) {
                    ChapterPicture::query()->updateOrCreate(
                        ['usx_code' => $usxCode, 'chapter' => $chapter],
                        ['picture_id' => $this->pictureImporter->import($slug)->id],
                    );
                }
            });
            $importedBooks[] = $usxCode;
            $this->info("{$usxCode}: ".count($book['chapters']).' fejezet.');
        }
        if ($importedBooks !== []) {
            $this->chapterPageCache->purge($importedBooks);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array<string, mixed> $book
     * @return list<string>
     */
    private function problems(string $usxCode, array $book): array
    {
        if (! in_array($usxCode, [...UsxCodes::oldTestamentUsx(), ...UsxCodes::newTestamentUsx()], true)) {
            return ['Ismeretlen könyv.'];
        }
        if (! is_array($book['chapters'] ?? null)) {
            return ['Hiányzik: chapters.'];
        }
        $problems = [];
        foreach ($book['chapters'] as $chapter => $slug) {
            if (! is_int($chapter) || $chapter < 1) {
                $problems[] = "Hibás fejezet: {$chapter}.";
            }
            if (! $this->pictureImporter->exists($slug)) {
                $problems[] = "{$chapter}. fejezet: hiányzó kép vagy képadat ({$slug}).";
            }
        }

        return $problems;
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
