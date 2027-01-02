<?php

namespace SzentirasHu\Data\Enum;

/**
 * The groups that the list of picture pages can be narrowed to.
 */
enum PicturePageGroup: string
{
    case Feasts = 'unnepek';
    case OldTestament = 'oszovetseg';
    case Gospels = 'evangeliumok';
    case NewTestament = 'ujszovetseg';

    public function label(): string
    {
        return match ($this) {
            self::Feasts => 'Vasárnapok és ünnepek',
            self::OldTestament => 'Ószövetség',
            self::Gospels => 'Evangéliumok',
            self::NewTestament => 'Többi újszövetségi könyv',
        };
    }
}
