<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SzentirasHu\Data\Enum\MarginNoteSide;

/**
 * A small picture or quotation beside a phrase of the text in the normal layout. The page shows
 * as many as there is room for; of those the ones with the lowest priority number come first.
 *
 * The phrase is written as in the default translation. Quotations of the Bible have a reference,
 * those of the Catechism of the Catholic Church the number of the paragraph.
 *
 * @property int $id
 * @property string $usx_code
 * @property int $chapter
 * @property int $verse
 * @property string $phrase
 * @property MarginNoteSide $side
 * @property int $priority
 * @property int $position
 * @property string $title
 * @property string|null $caption
 * @property string|null $body
 * @property string|null $source
 * @property string|null $reference
 * @property int|null $catechism
 * @property string|null $excerpt
 * @property int|null $picture_id
 * @property-read Picture|null $picture
 */
class MarginNote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'usx_code',
        'chapter',
        'verse',
        'phrase',
        'side',
        'priority',
        'position',
        'title',
        'caption',
        'body',
        'source',
        'reference',
        'catechism',
        'excerpt',
        'picture_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chapter' => 'integer',
            'verse' => 'integer',
            'side' => MarginNoteSide::class,
            'priority' => 'integer',
            'position' => 'integer',
            'catechism' => 'integer',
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
