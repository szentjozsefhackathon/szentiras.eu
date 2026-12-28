<?php

namespace SzentirasHu\Models;

use Database\Factories\PictureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A painting, object, manuscript or place shown on pericope pages. One picture can be used on
 * several pages. The files belong to the uuid, which changes whenever they are rendered again,
 * so their addresses can be cached forever.
 *
 * focus_x and focus_y (percent) mark the part that must stay visible when the picture is cropped.
 *
 * @property int $id
 * @property string $slug
 * @property string $uuid
 * @property string $title
 * @property string|null $creator
 * @property string|null $date
 * @property string|null $holder
 * @property string $alt
 * @property string $license
 * @property string|null $license_url
 * @property string|null $attribution
 * @property string|null $source_url
 * @property int $width
 * @property int $height
 * @property int $focus_x
 * @property int $focus_y
 */
class Picture extends Model
{
    /** @use HasFactory<PictureFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'uuid',
        'title',
        'creator',
        'date',
        'holder',
        'alt',
        'license',
        'license_url',
        'attribution',
        'source_url',
        'width',
        'height',
        'focus_x',
        'focus_y',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'focus_x' => 'integer',
            'focus_y' => 'integer',
        ];
    }

    /**
     * @return HasMany<PassageScene, $this>
     */
    public function scenes(): HasMany
    {
        return $this->hasMany(PassageScene::class);
    }

    /**
     * @return HasMany<PassageNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(PassageNote::class);
    }

    public function url(string $size): string
    {
        return route('pictures.show', ['uuid' => $this->uuid, 'size' => $size]);
    }

    /**
     * "Léon Cogniet: Jelenet a betlehemi gyermekgyilkosságból, 1824. Musée des Beaux-Arts, Rennes"
     */
    public function caption(): string
    {
        $caption = ($this->creator === null ? '' : "{$this->creator}: ").$this->title;
        if ($this->date !== null) {
            $caption .= ", {$this->date}";
        }

        return $this->holder === null ? $caption : "{$caption}. {$this->holder}";
    }

    public function isPublicDomain(): bool
    {
        return in_array(mb_strtolower($this->license), ['public domain', 'közkincs', 'cc0'], true);
    }
}
