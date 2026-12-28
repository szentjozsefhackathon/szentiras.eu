<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SzentirasHu\Data\Enum\PassageNoteKind;

/**
 * A note beside the text of a pericope page, tied to a phrase of one verse; without a verse it
 * belongs to the whole passage. Pericopes that share the verse show each other's notes.
 *
 * @property int $id
 * @property int $famous_passage_id
 * @property int|null $picture_id
 * @property int $position
 * @property PassageNoteKind $kind
 * @property int|null $chapter
 * @property int|null $verse
 * @property string|null $phrase
 * @property string $title
 * @property string|null $body
 * @property string|null $source
 * @property string|null $reference
 * @property string|null $excerpt
 * @property-read Picture|null $picture
 * @property-read FamousPassage $passage
 */
class PassageNote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'picture_id',
        'position',
        'kind',
        'chapter',
        'verse',
        'phrase',
        'title',
        'body',
        'source',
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
            'kind' => PassageNoteKind::class,
            'chapter' => 'integer',
            'verse' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Picture, $this>
     */
    public function picture(): BelongsTo
    {
        return $this->belongsTo(Picture::class);
    }

    /**
     * @return BelongsTo<FamousPassage, $this>
     */
    public function passage(): BelongsTo
    {
        return $this->belongsTo(FamousPassage::class, 'famous_passage_id');
    }
}
