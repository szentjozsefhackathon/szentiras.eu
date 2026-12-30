<?php

namespace SzentirasHu\Data\Entity;

use Eloquent;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Place represents a geographic location referenced in the Bible.
 *
 * @property int $id
 * @property string $external_id
 * @property string $type
 * @property string $friendly_id
 * @property string|null $comment
 * @property string|null $lon_lat
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \SzentirasHu\Data\Entity\PlaceVerse> $verseReferences
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereComment($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereExternalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereFriendlyId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereLonLat($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Place withCoordinates()
 * @property-read int|null $verse_references_count
 * @property-read string $name
 * @mixin Eloquent
 */
class Place extends Eloquent
{
    /** Hungarian names by external id, in the form used by the KNB translation. */
    private const NAMES_FILE = 'data/place-names.json';

    /** @var array<string, string>|null */
    private static ?array $hungarianNames = null;

    protected $table = 'places';

    protected $fillable = [
        'external_id',
        'type',
        'friendly_id',
        'comment',
        'lon_lat',
    ];

    public function verseReferences(): HasMany
    {
        return $this->hasMany(PlaceVerse::class);
    }

    /**
     * The Hungarian name; if there is none yet, the English one without the number which tells namesakes apart.
     */
    public function getNameAttribute(): string
    {
        self::$hungarianNames ??= json_decode((string) file_get_contents(resource_path(self::NAMES_FILE)), true, flags: JSON_THROW_ON_ERROR);

        return self::$hungarianNames[$this->external_id] ?? (string) preg_replace('/ \d+$/', '', $this->friendly_id);
    }

    /**
     * Only returns places that have longitude/latitude coordinates.
     */
    public function scopeWithCoordinates($query)
    {
        return $query->whereNotNull('lon_lat');
    }
}