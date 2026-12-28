<?php

namespace SzentirasHu\Service\FamousPassage;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagine\Image\AbstractFont;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\Imagine\ImagineFacade as Imagine;

/**
 * Keeps the uploaded file of a picture and the sizes the pages use: "large" for full-width
 * scenes, "small" for notes and phones, "share" for link previews (cropped around the focus, with
 * the name of the site).
 */
class PictureStorage
{
    public const SIZES = ['large', 'small', 'share'];

    private const MAX_DIMENSIONS = ['large' => 2000, 'small' => 900];

    private const SHARE_WIDTH = 1200;

    private const SHARE_HEIGHT = 630;

    private const BRAND = 'Szentírás.eu';

    private const BRAND_FONT = 'assets/fonts/NotoSerif-Regular.ttf';

    private const BRAND_FONT_SIZE = 42;

    private const BRAND_MARGIN = 44;

    private const BRAND_SHADE_WIDTH = 720;

    private const BRAND_SHADE_HEIGHT = 240;

    private const BRAND_SHADE_STEP = 3;

    /**
     * Fills in the picture's uuid and dimensions and writes its files. The caller saves the model.
     */
    public function store(Picture $picture, string $contents): void
    {
        $previousUuid = $picture->exists ? $picture->uuid : null;
        $image = Imagine::load($contents);
        $picture->uuid = (string) Str::uuid();
        $picture->width = $image->getSize()->getWidth();
        $picture->height = $image->getSize()->getHeight();

        Storage::put($this->path($picture->uuid, 'original'), $contents);
        foreach (self::MAX_DIMENSIONS as $size => $maxDimension) {
            $this->write($picture, $size, $image->thumbnail(new Box($maxDimension, $maxDimension)));
        }
        $this->write($picture, 'share', $this->shareImage($image, $picture));

        if ($previousUuid !== null) {
            Storage::deleteDirectory("pictures/{$previousUuid}");
        }
    }

    public function get(string $uuid, string $size): ?string
    {
        return Storage::get($this->path($uuid, $size));
    }

    private function shareImage(ImageInterface $image, Picture $picture): ImageInterface
    {
        $size = $image->getSize();
        $scale = max(self::SHARE_WIDTH / $size->getWidth(), self::SHARE_HEIGHT / $size->getHeight());
        $width = max(self::SHARE_WIDTH, (int) round($size->getWidth() * $scale));
        $height = max(self::SHARE_HEIGHT, (int) round($size->getHeight() * $scale));

        $shareImage = $image->copy()
            ->resize(new Box($width, $height))
            ->crop(
                new Point(
                    (int) round(($width - self::SHARE_WIDTH) * $picture->focus_x / 100),
                    (int) round(($height - self::SHARE_HEIGHT) * $picture->focus_y / 100),
                ),
                new Box(self::SHARE_WIDTH, self::SHARE_HEIGHT),
            );
        $this->addBrand($shareImage);

        return $shareImage;
    }

    /**
     * Writes the name of the site in the bottom left corner, over a shade that keeps it readable
     * on light pictures too.
     */
    private function addBrand(ImageInterface $image): void
    {
        $palette = new RGB;
        $drawer = $image->draw();
        for ($x = 0; $x < self::BRAND_SHADE_WIDTH; $x += self::BRAND_SHADE_STEP) {
            for ($y = 0; $y < self::BRAND_SHADE_HEIGHT; $y += self::BRAND_SHADE_STEP) {
                $strength = (1 - $x / self::BRAND_SHADE_WIDTH) * (1 - $y / self::BRAND_SHADE_HEIGHT);
                $bottom = self::SHARE_HEIGHT - 1 - $y;
                $drawer->rectangle(
                    new Point($x, $bottom - self::BRAND_SHADE_STEP + 1),
                    new Point($x + self::BRAND_SHADE_STEP - 1, $bottom),
                    $palette->color('14100d', (int) round(100 * min(1, 1.25 * $strength))),
                    true,
                );
            }
        }

        $font = Imagine::font(resource_path(self::BRAND_FONT), self::BRAND_FONT_SIZE, $palette->color('f5efe6'));
        assert($font instanceof AbstractFont);
        $drawer->text(
            self::BRAND,
            $font,
            new Point(self::BRAND_MARGIN, self::SHARE_HEIGHT - self::BRAND_MARGIN - $font->box(self::BRAND)->getHeight()),
        );
    }

    private function write(Picture $picture, string $size, ImageInterface $image): void
    {
        Storage::put($this->path($picture->uuid, $size), $image->get('jpg', ['jpeg_quality' => 82]));
    }

    private function path(string $uuid, string $size): string
    {
        return "pictures/{$uuid}/{$size}".($size === 'original' ? '' : '.jpg');
    }
}
