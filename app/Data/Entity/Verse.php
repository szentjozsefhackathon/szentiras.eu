<?php

namespace SzentirasHu\Data\Entity;

use Config;
use Eloquent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * This class represents ONE database record for a given bible verse, that means, its type will vary.
 *
 * @author berti
 * @property int $trans
 * @property string $gepi
 * @property int $chapter
 * @property int $numv
 * @property int $tip
 * @property string|null $verse
 * @property string|null $verseroot
 * @property string|null $ido
 * @property int $id
 * @property int $book_id
 * @property string $usx_code
 * @property-read \SzentirasHu\Data\Entity\Book $book
 * @property-read \SzentirasHu\Data\Entity\Book|null $books
 * @property-read \SzentirasHu\Data\Entity\Translation|null $translation
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereBookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereChapter($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereGepi($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereIdo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereNumv($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereTip($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereTrans($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereUsxCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereVerse($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Verse whereVerseroot($value)
 * @mixin Eloquent
 */
class Verse extends Eloquent
{

    public $timestamps = false;
    protected $table = 'tdverse';

    protected $fillable = [
        'usx_code',
        'gepi',
        'verse',
        'order',
        'chapter',
        'numv',
        'tip',
        'verseroot',
        'ido',
    ];

    /** @var array<int, array<int|string, string>>|null */
    private static ?array $typeMap = null;

    /** The configuration that $typeMap was built from. */
    private static ?array $typeMapDefinitions = null;

    public function book() : BelongsTo
    {
        return $this->belongsTo('SzentirasHu\Data\Entity\Book');
    }

    public function translation() : BelongsTo
    {
        return $this->belongsTo(\SzentirasHu\Data\Entity\Translation::class, 'trans');
    }

    /**
     * The names of the verse types by translation id and type id. Built once per process, because
     * it is needed for every single verse row; rebuilt only if the configuration changes.
     *
     * @return array<int, array<int|string, string>>
     */
    public static function getTypeMap(): array
    {
        $definitions = Config::get('translations.definitions');
        if (self::$typeMap === null || self::$typeMapDefinitions !== $definitions) {
            self::$typeMap = self::buildTypeMap($definitions);
            self::$typeMapDefinitions = $definitions;
        }

        return self::$typeMap;
    }

    /**
     * @param array<string, array<string, mixed>> $definitions
     * @return array<int, array<int|string, string>>
     */
    private static function buildTypeMap(array $definitions): array
    {
        $typeMap = [];
        foreach ($definitions as $definition) {
            foreach ($definition['verseTypes'] as $typeName => $typeIds) {
                foreach ($typeIds as $typeId => $typeValue) {
                    if ($typeName == 'heading') {
                        $typeMap[$definition['id']][$typeId] = $typeName . $typeValue;
                    } else {
                        $typeMap[$definition['id']][$typeValue] = $typeName;
                    }
                }
            }
        }

        return $typeMap;
    }

    public static function getHeadingTypes($translationAbbrev)
    {
        $typeMap = self::getTypeMap();
        $headingTypes = [];
        foreach ($typeMap as $types) {
            foreach ($types as $typeId => $typeName) {
                if (strpos($typeName, 'heading') !== false) {
                    $headingTypes[$translationAbbrev][] = $typeId;
                }
            }
        }
        return $headingTypes[$translationAbbrev];
    }

    public function getType()
    {
        $typeMap = self::getTypeMap();
        if (array_key_exists($this->tip, $typeMap[$this->trans] ?? [])) {
            return $typeMap[$this->trans][$this->tip];
        } else {
            return 'unknown';
        }
    }
}
