<?php

namespace SzentirasHu\Service\FamousPassage;

use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\Picture;

/**
 * Creates and updates pictures from the captions and licenses of a data file. The picture files
 * are read from the "pericope-pictures" folder of a disk.
 */
class PictureImporter
{
    private const PICTURE_DIRECTORY = 'pericope-pictures';

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $pictureData = [];

    /**
     * @var array<string, Picture>
     */
    private array $pictures = [];

    private string $disk = 'local';

    public function __construct(protected PictureStorage $pictureStorage) {}

    /**
     * @param array<string, array<string, mixed>> $pictureData
     */
    public function start(array $pictureData, string $disk): void
    {
        $this->pictureData = $pictureData;
        $this->pictures = [];
        $this->disk = $disk;
    }

    public function exists(string $slug): bool
    {
        return isset($this->pictureData[$slug]) && Storage::disk($this->disk)->exists($this->path($slug));
    }

    /**
     * The files are rendered again only when the picture is new or its file or focus has changed.
     */
    public function import(string $slug): Picture
    {
        if (isset($this->pictures[$slug])) {
            return $this->pictures[$slug];
        }
        $data = $this->pictureData[$slug];
        $picture = Picture::query()->firstOrNew(['slug' => $slug]);
        [$focusX, $focusY] = $data['focus'] ?? [50, 50];
        $picture->fill([
            'title' => $data['title'],
            'creator' => ($data['creator'] ?? '') ?: null,
            'date' => ($data['date'] ?? '') ?: null,
            'holder' => ($data['holder'] ?? '') ?: null,
            'alt' => $data['alt'],
            'license' => $data['license'],
            'license_url' => $data['license_url'] ?? null,
            'attribution' => $data['attribution'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'focus_x' => $focusX,
            'focus_y' => $focusY,
        ]);
        $contents = (string) Storage::disk($this->disk)->get($this->path($slug));
        if (! $picture->exists || $picture->isDirty(['focus_x', 'focus_y'])
            || $this->pictureStorage->get($picture->uuid, 'original') !== $contents) {
            $this->pictureStorage->store($picture, $contents);
        }
        $picture->save();

        return $this->pictures[$slug] = $picture;
    }

    private function path(string $slug): string
    {
        return self::PICTURE_DIRECTORY.'/'.$this->pictureData[$slug]['file'];
    }
}
