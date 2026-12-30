<?php

namespace SzentirasHu\Data\Enum;

/**
 * The parts of the Bible in which the books are listed for navigation. The deuterocanonical
 * books stand in the part where Catholic editions print them.
 */
enum BookGroup: string
{
    case Gospels = 'gospels';
    case PaulineLetters = 'pauline';
    case GeneralLetters = 'general';
    case Pentateuch = 'pentateuch';
    case Historical = 'historical';
    case Wisdom = 'wisdom';
    case Prophets = 'prophets';
    case Other = 'other';

    public static function fromUsxCode(?string $usxCode): self
    {
        return match ($usxCode) {
            'MAT', 'MRK', 'LUK', 'JHN', 'ACT' => self::Gospels,
            'ROM', '1CO', '2CO', 'GAL', 'EPH', 'PHP', 'COL', '1TH', '2TH', '1TI', '2TI', 'TIT', 'PHM', 'HEB' => self::PaulineLetters,
            'JAS', '1PE', '2PE', '1JN', '2JN', '3JN', 'JUD', 'REV' => self::GeneralLetters,
            'GEN', 'EXO', 'LEV', 'NUM', 'DEU' => self::Pentateuch,
            'JOS', 'JDG', 'RUT', '1SA', '2SA', '1KI', '2KI', '1CH', '2CH', 'EZR', 'NEH', 'TOB', 'JDT', 'EST', '1MA', '2MA' => self::Historical,
            'JOB', 'PSA', 'PRO', 'ECC', 'SNG', 'WIS', 'SIR' => self::Wisdom,
            'ISA', 'JER', 'LAM', 'BAR', 'EZK', 'DAN', 'HOS', 'JOL', 'AMO', 'OBA', 'JON', 'MIC', 'NAM', 'HAB', 'ZEP', 'HAG', 'ZEC', 'MAL' => self::Prophets,
            default => self::Other,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Gospels => 'Evangéliumok és Apostolok cselekedetei',
            self::PaulineLetters => 'Páli levelek',
            self::GeneralLetters => 'Egyetemes levelek és Jelenések',
            self::Pentateuch => 'Mózes öt könyve',
            self::Historical => 'Történeti könyvek',
            self::Wisdom => 'Bölcsességi könyvek',
            self::Prophets => 'Prófétai könyvek',
            self::Other => 'További könyvek',
        };
    }
}
