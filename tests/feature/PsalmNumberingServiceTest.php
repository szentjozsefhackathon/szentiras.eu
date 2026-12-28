<?php

namespace SzentirasHu\Test;

use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Reference\PsalmNumberingService;
use SzentirasHu\Test\Common\TestCase;

class PsalmNumberingServiceTest extends TestCase
{
    private function translation(string $abbreviation): Translation
    {
        $translation = new Translation;
        $translation->abbrev = $abbreviation;

        return $translation;
    }

    private function convert(string $reference, string $from, string $to): string
    {
        return app(PsalmNumberingService::class)
            ->convert(CanonicalReference::fromString($reference), $this->translation($from), $this->translation($to))
            ->toString();
    }

    /**
     * @return list<array{string, string}>
     */
    public static function defaultToVulgate(): array
    {
        return [
            ['Zsolt 8', 'Zsolt 8'],
            ['Zsolt 9', 'Zsolt 9'],
            ['Zsolt 10', 'Zsolt 10,1-18'],
            ['Zsolt 11,2-3', 'Zsolt 10,2-3'],
            ['Zsolt 23', 'Zsolt 22'],
            ['Zsolt 23,1-3.5', 'Zsolt 22,1-3.5'],
            ['Zsolt 114', 'Zsolt 113,1-8'],
            ['Zsolt 115,1', 'Zsolt 113,9'],
            ['Zsolt 116', 'Zsolt 114;115'],
            ['Zsolt 116,12', 'Zsolt 115,3'],
            ['Zsolt 119,105', 'Zsolt 118,105'],
            ['Zsolt 147', 'Zsolt 146;147'],
            ['Zsolt 150', 'Zsolt 150'],
            ['Zsolt 22,30-23,2', 'Zsolt 21;22,1-2'],
            ['Dán 13', 'Dán 13'],
            ['Zsolt', 'Zsolt'],
        ];
    }

    #[DataProvider('defaultToVulgate')]
    public function test_default_numbers_become_vulgate_numbers(string $default, string $vulgate): void
    {
        $this->assertSame($vulgate, $this->convert($default, 'SZIT', 'KAL'));
    }

    public function test_vulgate_numbers_become_default_numbers(): void
    {
        $this->assertSame('Zsolt 23', $this->convert('Zsolt 22', 'KAL', 'SZIT'));
        $this->assertSame('Zsolt 10;11', $this->convert('Zsolt 10', 'KAL', 'SZIT'));
        $this->assertSame('Zsolt 114;115', $this->convert('Zsolt 113', 'KAL', 'SZIT'));
        $this->assertSame('Zsolt 116,10-19', $this->convert('Zsolt 115', 'KAL', 'SZIT'));
        $this->assertSame('Zsolt 147,12-20', $this->convert('Zsolt 147', 'KAL', 'SZIT'));
    }

    public function test_translations_with_the_same_numbering_are_not_converted(): void
    {
        $this->assertSame('Zsolt 23', $this->convert('Zsolt 23', 'SZIT', 'RUF'));
        $this->assertSame('Zsolt 22', $this->convert('Zsolt 22', 'KAL', 'KAL'));
    }
}
