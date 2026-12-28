<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SzentirasHu\Data\Enum\ScenePlacement;
use SzentirasHu\Data\Enum\SceneTextSide;

/**
 * A full-width part of a pericope page before or after the text: a picture, an exact quotation,
 * or both. The quotation is stored as a reference; the excerpt narrows it to a part of the text.
 *
 * @property int $id
 * @property int $famous_passage_id
 * @property int|null $picture_id
 * @property int $position
 * @property ScenePlacement $placement
 * @property SceneTextSide $text_side
 * @property string|null $heading
 * @property string|null $body
 * @property string|null $reference
 * @property string|null $excerpt
 * @property-read Picture|null $picture
 */
class PassageScene extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'picture_id',
        'position',
        'placement',
        'text_side',
        'heading',
        'body',
        'reference',
        'excerpt',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'placement' => ScenePlacement::class,
            'text_side' => SceneTextSide::class,
        ];
    }

    /**
     * @return BelongsTo<Picture, $this>
     */
    public function picture(): BelongsTo
    {
        return $this->belongsTo(Picture::class);
    }
}
