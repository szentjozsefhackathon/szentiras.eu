<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The picture of the most characteristic story of a chapter, shown on the page of the book.
 *
 * @property int $id
 * @property string $usx_code
 * @property int $chapter
 * @property int $picture_id
 * @property-read Picture $picture
 */
class ChapterPicture extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'usx_code',
        'chapter',
        'picture_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chapter' => 'integer',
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
