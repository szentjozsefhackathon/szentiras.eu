<?php

namespace SzentirasHu\Test;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Models\DictionaryEntry;
use SzentirasHu\Models\DictionaryMeaning;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Models\StrongWord;
use SzentirasHu\Test\Common\TestCase;

class GreekWordPanelTest extends TestCase
{
    use RefreshDatabase;

    private const GREEK_TRANSLATION_ID = 7;

    protected function afterRefreshingDatabase(): void
    {
        $this->resetPostgresSequences();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function createGreekBook(): void
    {
        $book = new Book();
        $book->translation_id = self::GREEK_TRANSLATION_ID;
        $book->name = 'Evangélium Máté szerint';
        $book->abbrev = 'Mt';
        $book->link = 'Mt';
        $book->old_testament = 0;
        $book->order = 1;
        $book->usx_code = 'MAT';
        $book->save();

        $greekVerse = new GreekVerse();
        $greekVerse->source = 'test';
        $greekVerse->gepi = 'MAT_1_1';
        $greekVerse->usx_code = 'MAT';
        $greekVerse->chapter = 1;
        $greekVerse->verse = 1;
        $greekVerse->text = 'Βίβλος γενέσεως Ἀβραάμ.¶';
        $greekVerse->json = '[]';
        $greekVerse->strongs = 'βίβλος γένεσις Ἀβραάμ';
        $greekVerse->strong_transliterations = 'biblos genesis Abraam';
        $greekVerse->strong_normalizations = '';
        $greekVerse->save();
    }

    public function test_annotated_words_carries_lookup_data_and_paragraph_break(): void
    {
        $verse = new GreekVerse();
        $verse->usx_code = 'MAT';
        $verse->chapter = 1;
        $verse->verse = 1;
        $verse->text = 'Βίβλος γενέσεως Ἀβραάμ.¶';
        $verse->strongs = 'βίβλος γένεσις Ἀβραάμ';
        $verse->strong_transliterations = 'biblos genesis Abraam';

        $words = $verse->annotatedWords();

        $this->assertCount(3, $words);

        $this->assertSame('Βίβλος', $words[0]['printed']);
        $this->assertSame(0, $words[0]['i']);
        $this->assertSame('βίβλος', $words[0]['strong']);
        $this->assertSame('biblos', $words[0]['translit']);
        $this->assertSame('MAT', $words[0]['usx_code']);
        $this->assertSame(1, $words[0]['chapter']);
        $this->assertSame(1, $words[0]['verse']);
        $this->assertFalse($words[0]['hasBreak']);

        // The paragraph marker is stripped from the printed word but recorded as a break.
        $this->assertSame('Ἀβραάμ.', $words[2]['printed']);
        $this->assertSame(2, $words[2]['i']);
        $this->assertTrue($words[2]['hasBreak']);
    }

    public function test_reading_page_renders_clickable_greek_words_and_panel(): void
    {
        $this->createGreekBook();

        $response = $this->get('/GNT/Mt1');

        $response->assertStatus(200);
        $response->assertSee('class="greekWord clickable-greek"', false);
        $response->assertSee('data-usx="MAT"', false);
        $response->assertSee('data-i="0"', false);
        $response->assertSee('id="greekWordOffcanvas"', false);
    }

    private function createDictionaryMeaning(int $strongWordNumber, int $order, string $meaning): void
    {
        $dictionaryMeaning = new DictionaryMeaning();
        $dictionaryMeaning->strong_word_number = $strongWordNumber;
        $dictionaryMeaning->order = $order;
        $dictionaryMeaning->meaning = $meaning;
        $dictionaryMeaning->explanation = 'test explanation';
        $dictionaryMeaning->source = 'test';
        $dictionaryMeaning->save();
    }

    public function test_verse_word_translations_returns_first_meaning_per_word(): void
    {
        $greekVerse = new GreekVerse();
        $greekVerse->source = 'test';
        $greekVerse->gepi = 'MAT_1_1';
        $greekVerse->usx_code = 'MAT';
        $greekVerse->chapter = 1;
        $greekVerse->verse = 1;
        $greekVerse->text = 'Βίβλος γενέσεως Ἀβραάμ.¶';
        $greekVerse->json = json_encode([
            ['word' => 'Βίβλος', 'strong' => '976', 'morphology' => 'N-NSF'],
            ['word' => 'γενέσεως', 'strong' => '1078', 'morphology' => 'N-GSF'],
            ['word' => 'Ἀβραάμ', 'strong' => '11', 'morphology' => 'N-PRI'],
        ]);
        $greekVerse->strongs = 'βίβλος γένεσις Ἀβραάμ';
        $greekVerse->strong_transliterations = 'biblos genesis Abraam';
        $greekVerse->strong_normalizations = '';
        $greekVerse->save();

        // The endpoint must return the meaning with the lowest order for each word.
        $this->createDictionaryMeaning(976, 2, 'irat');
        $this->createDictionaryMeaning(976, 1, 'könyv');
        $this->createDictionaryMeaning(1078, 1, 'származás');

        $response = $this->get('/ai-greek-verse/MAT/1/1');

        $response->assertStatus(200);
        $response->assertExactJson([
            0 => 'könyv',
            1 => 'származás',
            2 => null,
        ]);
    }

    private function createVerseWithDictionaryWord(): void
    {
        $this->createGreekBook();
        GreekVerse::query()->where('gepi', 'MAT_1_1')->update(['json' => json_encode([
            ['word' => 'Βίβλος', 'strong' => '976', 'morphology' => 'N-NSF'],
        ])]);

        $strongWord = new StrongWord();
        $strongWord->number = 976;
        $strongWord->lemma = 'βίβλος';
        $strongWord->transliteration = 'biblos';
        $strongWord->normalized = 'biblos';
        $strongWord->save();
    }

    public function test_word_panel_shows_every_part_of_the_entry_under_its_own_heading(): void
    {
        $this->createVerseWithDictionaryWord();
        $this->createDictionaryMeaning(976, 2, 'irat');
        $this->createDictionaryMeaning(976, 1, 'könyv');
        $entry = new DictionaryEntry();
        $entry->strong_word_number = 976;
        $entry->paradigm = 'βίβλος, -ου, ἡ';
        $entry->etymology = 'a papirusz nevéből';
        $entry->notes = 'az evangélium első szava';
        $entry->source = 'test';
        $entry->save();

        $html = $this->get('/ai-greek/MAT/1/1/0')->assertOk()->json();

        $this->assertMatchesRegularExpression(
            '~Βίβλος.*Szótári alak.*find-all/976.*βίβλος, -ου, ἡ.*biblos.*Jelentései.*<strong>könyv</strong>.*<strong>irat</strong>.*Eredete.*a papirusz nevéből.*Megjegyzés.*az evangélium első szava.*MI által generált~su',
            $html,
        );
    }

    public function test_word_panel_shows_the_lemma_of_a_word_without_an_entry(): void
    {
        $this->createVerseWithDictionaryWord();

        $html = $this->get('/ai-greek/MAT/1/1/0')->assertOk()->json();

        $this->assertStringContainsString('βίβλος', $html);
        $this->assertStringNotContainsString('Jelentés', $html);
        $this->assertStringNotContainsString('MI által generált', $html);
    }

    public function test_verse_word_translations_returns_404_for_unknown_verse(): void
    {
        $response = $this->get('/ai-greek-verse/MAT/9/9');

        $response->assertStatus(404);
    }
}
