<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use JsonException;
use SzentirasHu\Data\Enum\PassageNoteKind;
use SzentirasHu\Data\Enum\ScenePlacement;
use SzentirasHu\Data\Enum\SceneTextSide;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\FamousPassage\ChapterPageCache;
use SzentirasHu\Service\FamousPassage\FamousPassageService;
use SzentirasHu\Service\FamousPassage\PericopePageService;
use SzentirasHu\Service\FamousPassage\PictureStorage;

/**
 * Creates and updates the picture pages described in resources/data/pericope-pages: pictures.json
 * holds the captions and licenses, every other file is one page. The picture files are read from
 * the "pericope-pictures" folder of a disk.
 *
 * The introduction and the explanation (content, Markdown) are replaced only when the file has them.
 *
 * Quotations are given as references. A page is refused when an excerpt or a linked phrase is
 * not word for word in the text of the site.
 */
class ImportPericopePages extends Command
{
    private const DATA_DIRECTORY = 'data/pericope-pages';

    private const PICTURE_DIRECTORY = 'pericope-pictures';

    protected $signature = 'szentiras:import-pericope-pages
        {slugs?* : Only these pages}
        {--directory= : Folder of the JSON files instead of resources/data/pericope-pages}
        {--disk=local : Disk that holds the picture files}
        {--publish : Publish the pages; without it new pages are drafts and existing ones keep their state}';

    protected $description = 'Create and update the picture pages of the readings from the data files.';

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $pictureData = [];

    /**
     * @var array<string, Picture>
     */
    private array $pictures = [];

    public function __construct(
        protected FamousPassageService $famousPassageService,
        protected PericopePageService $pericopePageService,
        protected PictureStorage $pictureStorage,
        protected ChapterPageCache $chapterPageCache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $directory = $this->option('directory') ?? resource_path(self::DATA_DIRECTORY);
        $this->pictures = [];
        try {
            $this->pictureData = $this->read("{$directory}/pictures.json");
            $pages = [];
            foreach (File::glob("{$directory}/*.json") as $file) {
                $slug = basename($file, '.json');
                if ($slug !== 'pictures' && ($this->argument('slugs') === [] || in_array($slug, $this->argument('slugs'), true))) {
                    $pages[$slug] = $this->read($file);
                }
            }
        } catch (JsonException $exception) {
            $this->error("Hibás adatfájl: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $failed = false;
        $usxCodes = [];
        foreach ($pages as $slug => $page) {
            $problems = $this->problems($page);
            if ($problems !== []) {
                $this->error("{$slug}: kihagyva.");
                array_map(fn (string $problem) => $this->line("  - {$problem}"), $problems);
                $failed = true;

                continue;
            }
            $passage = $this->import($slug, $page);
            $usxCodes[] = $passage->usx_code;
            $this->info("{$slug}: {$passage->reference}, ".($passage->hasPublicPicturePage() ? 'nyilvános.' : 'vázlat.'));
        }
        if ($usxCodes !== []) {
            $this->chapterPageCache->purge($usxCodes);
            $this->call('cdn:purge');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array<string, mixed> $page
     */
    private function import(string $slug, array $page): FamousPassage
    {
        $passage = FamousPassage::query()->where('slug', $slug)->first();
        $attributes = [
            'name' => $page['name'],
            'alternative_names' => $page['alternative_names'] ?? [],
            'reference' => $page['reference'],
            ...(array) $this->famousPassageService->locate($page['reference']),
            'seo_title' => $page['seo_title'] ?? null,
            'seo_description' => $page['seo_description'] ?? null,
        ];
        if ($passage === null) {
            $passage = new FamousPassage([
                ...$attributes,
                'slug' => $slug,
                'is_famous' => false,
                'is_active' => false,
                'is_illustrated' => true,
                'position' => ((int) FamousPassage::query()->max('position')) + 1,
            ]);
        } elseif (! $passage->is_famous) {
            $passage->fill($attributes);
        }
        $passage->occasion = $page['occasion'] ?? null;
        $passage->fill(array_intersect_key($page, array_flip(['introduction', 'content'])));
        if ($this->option('publish')) {
            $passage->is_active = true;
            $passage->is_illustrated = true;
        }
        $passage->save();

        $this->pericopePageService->replaceContent(
            $passage,
            array_map(fn (array $scene): array => [
                'placement' => $scene['placement'],
                'text_side' => $scene['side'] ?? SceneTextSide::Bottom->value,
                'heading' => $scene['heading'] ?? null,
                'body' => $scene['body'] ?? null,
                'reference' => $scene['reference'] ?? null,
                'excerpt' => $scene['excerpt'] ?? null,
                'picture_id' => $this->picture($scene['picture'] ?? null)?->id,
            ], $page['scenes']),
            array_map(function (array $note): array {
                [$chapter, $verse] = $this->chapterAndVerse($note);

                return [
                    'kind' => $note['kind'],
                    'chapter' => $chapter,
                    'verse' => $verse,
                    'phrase' => $note['phrase'] ?? null,
                    'title' => $note['title'],
                    'body' => $note['body'] ?? null,
                    'source' => $note['source'] ?? null,
                    'reference' => $note['reference'] ?? null,
                    'excerpt' => $note['excerpt'] ?? null,
                    'picture_id' => $this->picture($note['picture'] ?? null)?->id,
                ];
            }, $page['notes']),
        );

        return $passage;
    }

    /**
     * @param array<string, mixed> $page
     * @return list<string>
     */
    private function problems(array $page): array
    {
        $problems = [];
        foreach (['name', 'reference', 'scenes', 'notes'] as $key) {
            if (! isset($page[$key])) {
                return ["Hiányzik: {$key}."];
            }
        }
        if ($this->famousPassageService->locate($page['reference']) === null) {
            return ["A hely nem található: {$page['reference']}."];
        }

        foreach ([...$page['scenes'], ...$page['notes']] as $item) {
            $label = $item['title'] ?? $item['picture'] ?? $item['reference'] ?? 'jelenet';
            if (isset($item['reference']) && ! $this->pericopePageService->canQuote($item['reference'], $item['excerpt'] ?? null)) {
                $problems[] = "{$label}: az idézet nincs szó szerint a szövegben ({$item['reference']}: ".($item['excerpt'] ?? 'nincs ilyen hely').').';
            }
            if (isset($item['picture']) && ! $this->pictureExists($item['picture'])) {
                $problems[] = "{$label}: hiányzó kép vagy képadat ({$item['picture']}).";
            }
        }
        foreach ($page['scenes'] as $scene) {
            if (ScenePlacement::tryFrom($scene['placement'] ?? '') === null
                || (isset($scene['side']) && SceneTextSide::tryFrom($scene['side']) === null)) {
                $problems[] = 'Ismeretlen jelenethely: '.json_encode($scene, JSON_UNESCAPED_UNICODE);
            }
        }
        foreach ($page['notes'] as $note) {
            $kind = PassageNoteKind::tryFrom($note['kind'] ?? '');
            if ($kind === null || ! isset($note['title']) || ! isset($note[$kind === PassageNoteKind::Quotation ? 'reference' : 'body'])) {
                $problems[] = 'Hiányos jegyzet: '.json_encode($note, JSON_UNESCAPED_UNICODE);

                continue;
            }
            [$chapter, $verse] = $this->chapterAndVerse($note);
            if ($verse !== null && ! $this->pericopePageService->hasPhrase($page['reference'], (int) $chapter, $verse, (string) ($note['phrase'] ?? ''))) {
                $problems[] = "{$note['title']}: a kifejezés nincs a versben ({$note['verse']}: ".($note['phrase'] ?? '').').';
            }
        }

        return $problems;
    }

    private function pictureExists(string $slug): bool
    {
        return isset($this->pictureData[$slug]) && Storage::disk($this->option('disk'))->exists($this->picturePath($slug));
    }

    /**
     * The files are rendered again only when the picture is new or its file or focus has changed.
     */
    private function picture(?string $slug): ?Picture
    {
        if ($slug === null || isset($this->pictures[$slug])) {
            return $slug === null ? null : $this->pictures[$slug];
        }
        $data = $this->pictureData[$slug];
        $picture = Picture::query()->firstOrNew(['slug' => $slug]);
        [$focusX, $focusY] = $data['focus'] ?? [50, 50];
        $picture->fill([
            'title' => $data['title'],
            'creator' => $data['creator'] ?? null,
            'date' => $data['date'] ?? null,
            'holder' => $data['holder'] ?? null,
            'alt' => $data['alt'],
            'license' => $data['license'],
            'license_url' => $data['license_url'] ?? null,
            'attribution' => $data['attribution'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'focus_x' => $focusX,
            'focus_y' => $focusY,
        ]);
        $contents = (string) Storage::disk($this->option('disk'))->get($this->picturePath($slug));
        if (! $picture->exists || $picture->isDirty(['focus_x', 'focus_y'])
            || $this->pictureStorage->get($picture->uuid, 'original') !== $contents) {
            $this->pictureStorage->store($picture, $contents);
        }
        $picture->save();

        return $this->pictures[$slug] = $picture;
    }

    private function picturePath(string $slug): string
    {
        return self::PICTURE_DIRECTORY.'/'.$this->pictureData[$slug]['file'];
    }

    /**
     * @param array<string, mixed> $note
     * @return array{0: int|null, 1: int|null}
     */
    private function chapterAndVerse(array $note): array
    {
        return isset($note['verse']) ? array_map('intval', explode(',', $note['verse'], 2)) : [null, null];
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
