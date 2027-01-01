<?php

namespace SzentirasHu\Test\Kaldi1626;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SzentirasHu\Service\Kaldi1626\Kaldi1626TextParser;

class Kaldi1626TextParserTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function markedUpVerses(): array
    {
        return [
            'spaces' => ["mōdván : Hol vagyon  a' ki  ( mert láttuk ) joͤtt ?", "mōdván: Hol vagyon a' ki (mert láttuk) joͤtt?"],
            'words printed together' => ['így íratott-== ==meg', 'így íratott-meg'],
            'words printed together without a hyphen' => ['ugy== ==mond az Úr', 'ugymond az Úr'],
            'incomplete marks' => ['mongyátok- ==is , úgy-==  ==mint', 'mongyátok-is, úgy-mint'],
            'incomplete mark at a broken word' => ['( ha le-==@@het )', '(ha lehet)'],
            'incomplete mark before punctuation' => ['el-lene-==  : hogy', 'el-lene: hogy'],
            'divided word' => ['Abrahám nem-@@zé Iſaákot .', 'Abrahám nemzé Iſaákot.'],
            'accent beside the letter' => ['oͤˊket , midoͤˊn', "oͤ\u{0301}ket, midoͤ\u{0301}n"],
            'wavy line above m and n only' => ["ſem\u{0304}i min\u{0304}yája mōdván hanē", "ſem\u{0303}i min\u{0303}yája mōdván hanē"],
            'break without a hyphen' => ['minden teſt@@ten', 'minden teſtten'],
        ];
    }

    #[DataProvider('markedUpVerses')]
    public function test_the_marks_of_the_corpus_are_resolved(string $markedUp, string $expected): void
    {
        $this->assertSame([$expected], (new Kaldi1626TextParser)->parseOriginal([$markedUp]));
    }

    public function test_a_hyphen_is_kept_at_the_end_of_the_line_if_the_word_has_it_elsewhere(): void
    {
        $verses = (new Kaldi1626TextParser)->parseOriginal(['A' => 'és meg-@@háborodék , le-@@het', 'B' => 'meg-háborodék , lehet']);

        $this->assertSame(['A' => 'és meg-háborodék, lehet', 'B' => 'meg-háborodék, lehet'], $verses);
    }

    public function test_an_unknown_word_keeps_its_hyphen_after_a_usual_prefix_only(): void
    {
        $prefixes = str_repeat('meg-láta el-méne ', 10);
        $verses = (new Kaldi1626TextParser)->parseOriginal([$prefixes, 'meg-@@kéré el-@@távozék el-@@lene', 'távozott']);

        $this->assertSame('meg-kéré el-távozék ellene', $verses[1]);
    }

    public function test_sentences_of_the_normalized_text_begin_with_a_capital_letter(): void
    {
        $parser = new Kaldi1626TextParser;

        $this->assertSame('Íme, jöve. Azok pedig: hol?', $parser->parseNormalized('íme , jöve . azok  pedig : hol ?', 'ÍMé, joͤve.'));
        $this->assertSame('mondván: hol vagyon', $parser->parseNormalized('mondván : hol vagyon', 'mōdván: Hol vagyon'));
    }
}
