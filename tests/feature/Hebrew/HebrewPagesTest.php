<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Support\Facades\Cache;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Hebrew\HebrewTextService;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

/**
 * The seeded TESTTRANS translation has the verses 3 and 4 of the second chapter of Genesis.
 */
class HebrewPagesTest extends FastDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['hebrew.enabled' => true, 'hebrew.versification.TESTTRANS' => []]);
    }

    private function createVerses(): void
    {
        foreach ([[1, 1], [2, 3], [2, 4], [2, 5], [3, 1]] as [$chapter, $verse]) {
            HebrewVerse::factory()->create(['chapter' => $chapter, 'verse' => $verse]);
        }
    }

    private function createWord(string $strong = '1254a', string ...$meanings): HebrewWord
    {
        $word = HebrewWord::factory()->create([
            'strong' => $strong, 'lemma' => 'בָּרָא', 'consonants' => 'ברא', 'transliteration' => 'bārāʾ', 'normalized' => 'vara', 'gloss' => 'shape',
        ]);
        foreach ($meanings as $order => $meaning) {
            $word->meanings()->create(['order' => $order, 'meaning' => $meaning, 'explanation' => "{$meaning}: magyarázat"]);
        }

        return $word;
    }

    public function test_pages_are_missing_until_the_text_is_imported(): void
    {
        $this->get('/WLC')->assertNotFound();
    }

    public function test_landing_page_lists_the_books(): void
    {
        $this->createVerses();

        $this->get('/WLC')
            ->assertOk()
            ->assertSee('<title>Héber Biblia online – magyar fordítással és szótárral</title>', false)
            ->assertSee('<h1>Héber Biblia</h1>', false)
            ->assertSee('Az Ószövetség eredeti szövege')
            ->assertSee('<meta property="og:image" content="'.asset('img/heber-biblia.jpg').'">', false)
            ->assertSee('<meta name="description" content="A héber Biblia (Tanakh) teljes szövege online', false)
            ->assertSee('<a href="/WLC/Ter1">A teremtés</a>', false)
            ->assertDontSee('23. zsoltár')
            ->assertSee('<nav class="bookList"', false)
            ->assertSee('<p class="bookPassages-opening hebrewText" lang="he" dir="rtl">', false)
            ->assertSee('data-usx="GEN" data-chapter="1" data-verse="1" data-i="1"', false)
            ->assertSee('id="greekWordOffcanvas"', false)
            ->assertDontSee('btn-outline-primary', false)
            ->assertSee('href="/WLC/Ter"', false)
            ->assertSee('Open Scriptures Hebrew Bible')
            ->assertDontSee('<meta name="robots" content="noindex">', false);
    }

    public function test_a_chapter_is_shown_with_clickable_words_and_navigation(): void
    {
        $this->createVerses();

        $this->get('/WLC/Ter2')
            ->assertOk()
            ->assertSee('id="v_GEN_2_3"', false)
            ->assertDontSee('id="v_GEN_1_1"', false)
            ->assertSee('data-usx="GEN" data-chapter="2" data-verse="3" data-i="1" tabindex="0" role="button" data-accented="בָּרָ֣א">בָּרָא</span>', false)
            ->assertSee(route('hebrewText.show', 'Ter1'))
            ->assertSee(route('hebrewText.show', 'Ter3'))
            ->assertDontSee('class="hebrewVerse mark"', false);
    }

    public function test_every_chapter_has_its_own_title_and_heading(): void
    {
        $this->createVerses();
        $bookName = app(HebrewTextService::class)->getBooks()->firstWhere('usx_code', 'GEN')->name;

        foreach ([2, 3] as $chapter) {
            $this->get("/WLC/Ter{$chapter}")
                ->assertOk()
                ->assertSee("<title>{$bookName} {$chapter}. fejezet héberül – Héber Biblia</title>", false)
                ->assertSee("<h1 class=\"h2\">{$bookName} {$chapter}. fejezet héberül</h1>", false)
                ->assertSee("<meta name=\"description\" content=\"{$bookName} {$chapter}. fejezet héberül: ", false);
        }
    }

    public function test_the_psalms_are_named_by_their_number(): void
    {
        Book::query()->where('usx_code', 'GEN')->update(['usx_code' => 'PSA', 'abbrev' => 'Zsolt', 'name' => 'A Zsoltárok könyve']);
        HebrewVerse::factory()->create(['usx_code' => 'PSA', 'chapter' => 23, 'verse' => 1]);

        $this->get('/WLC/Zsolt23')
            ->assertOk()
            ->assertSee('<title>23. zsoltár héberül – Héber Biblia</title>', false)
            ->assertSee('<h1 class="h2">23. zsoltár héberül</h1>', false);
        $this->get('/WLC')->assertSee('<a href="/WLC/Zsolt23">23. zsoltár</a>', false);
    }

    public function test_the_text_is_continuous_with_paragraphs_at_the_open_sections(): void
    {
        $word = ['text' => 'אוֹר', 'lemma' => '216', 'morph' => 'HNcbsa'];
        foreach ([1 => '׃', 2 => '׃ פ', 3 => '׃ ס', 4 => '׃ פ'] as $verse => $after) {
            HebrewVerse::factory()->create(['chapter' => 1, 'verse' => $verse, 'words' => [[...$word, 'after' => $after]]]);
        }

        $response = $this->get('/WLC/Ter1')->assertOk()->assertDontSee('hebrewVerseRow', false);

        $this->assertSame(2, substr_count((string) $response->getContent(), '<div class="hebrewParagraph">'));
        $response->assertSeeInOrder(['v_GEN_1_2', '<div class="hebrewParagraph">', 'v_GEN_1_3'], false);
    }

    public function test_poetic_chapters_have_a_row_for_every_verse(): void
    {
        $this->createVerses();
        config(['hebrew.poetic_chapters' => ['GEN' => [2, 2]]]);

        $this->get('/WLC/Ter2')->assertOk()->assertSee('hebrewVerseRow', false)->assertDontSee('hebrewParagraph', false);
        $this->get('/WLC/Ter3')->assertOk()->assertDontSee('hebrewVerseRow', false);
    }

    public function test_a_book_opens_at_its_first_chapter(): void
    {
        $this->createVerses();

        $this->get('/WLC/Ter')->assertOk()->assertSee('id="v_GEN_1_1"', false);
    }

    public function test_the_verses_of_the_reference_are_highlighted(): void
    {
        $this->createVerses();

        $response = $this->get('/WLC/Ter2,3-4')->assertOk();

        $response->assertSee('id="v_GEN_2_3" class="hebrewVerse mark"', false);
        $response->assertSee('id="v_GEN_2_4" class="hebrewVerse mark"', false);
        $response->assertSee('id="v_GEN_2_5" class="hebrewVerse"', false);
    }

    public function test_unknown_books_and_chapters_are_not_found(): void
    {
        $this->createVerses();

        $this->get('/WLC/Mt1')->assertNotFound();
        $this->get('/WLC/Ter99')->assertNotFound();
        $this->get('/WLC/nincsilyen')->assertNotFound();
    }

    public function test_a_translation_can_be_read_next_to_the_text(): void
    {
        $this->createVerses();

        $this->get('/WLC/Ter2?compare=TESTTRANS')
            ->assertOk()
            ->assertSee('compareGridHeader', false)
            ->assertSeeInOrder(['id="v_GEN_2_3"', 'verse ', 'id="v_GEN_2_4"', 'verse '], false);
    }

    public function test_only_translations_numbered_like_the_hebrew_text_can_be_compared(): void
    {
        $this->createVerses();
        config(['hebrew.versification' => []]);

        $this->get('/WLC/Ter2?compare=TESTTRANS')
            ->assertOk()
            ->assertDontSee('compareGrid', false)
            ->assertDontSee('Párhuzamos olvasás');
    }

    public function test_the_written_and_the_read_form_are_told_apart(): void
    {
        HebrewVerse::factory()->create(['chapter' => 1, 'verse' => 1, 'words' => [
            ['text' => 'הוצא', 'lemma' => '3318', 'morph' => 'HVhv2ms', 'after' => '', 'reading' => 'ketiv'],
            ['text' => 'הַיְצֵ֣א', 'lemma' => '3318', 'morph' => 'HVhv2ms', 'after' => '', 'reading' => 'qere'],
        ]]);

        $response = $this->get('/WLC/Ter1')->assertOk();

        $response->assertSeeInOrder(['class="ketiv"', '>(<span', 'הוצא</span>)', 'class="qere"', '>[<span', 'data-accented="הַיְצֵ֣א">הַיְצֵא</span>]'], false);
    }

    public function test_word_panel_explains_every_part_of_the_word(): void
    {
        $this->createVerses();
        HebrewWord::factory()->create(['strong' => '7225', 'transliteration' => 'rēʾšît', 'gloss' => 'beginning']);

        $html = $this->get('/WLC/szo/GEN/1/1/0')->assertOk()->json();

        $this->assertStringContainsString('-ban, -ben; által', $html);
        $this->assertStringContainsString('főnév, nőnem, egyes szám, status absolutus', $html);
        $this->assertStringContainsString('rēʾšît', $html);
        $this->assertStringContainsString(route('hebrewDictionary.show', '7225'), $html);
        $this->assertStringContainsString('A magyar szócikk még készül.', $html);
        $this->assertStringContainsString('beginning', $html);
    }

    public function test_word_panel_shows_the_hungarian_entry(): void
    {
        $this->createVerses();
        $this->createWord('1254a', 'teremt', 'létrehoz');

        $html = $this->get('/WLC/szo/GEN/1/1/1')->assertOk()->json();

        $this->assertStringContainsString('teremt: magyarázat', $html);
        $this->assertStringContainsString('<strong>létrehoz</strong>', $html);
        $this->assertStringContainsString('Jelentései', $html);
        $this->assertStringNotContainsString('Eredete', $html);
        $this->assertStringNotContainsString('Megjegyzés', $html);
        $this->assertStringNotContainsString('shape', $html);
    }

    public function test_word_panel_works_for_a_prefix_without_a_dictionary_word(): void
    {
        HebrewVerse::factory()->create(['chapter' => 1, 'verse' => 1, 'words' => [
            ['text' => 'ל/וֹ', 'lemma' => 'l', 'morph' => 'HR/Sp3ms', 'after' => ''],
        ]]);

        $html = $this->get('/WLC/szo/GEN/1/1/0')->assertOk()->json();

        $this->assertStringContainsString('-nak, -nek; -hoz, -hez', $html);
        $this->assertStringContainsString('névmási rag, 3. személy, hímnem, egyes szám', $html);
        $this->assertStringNotContainsString('Minden előfordulás', $html);
    }

    public function test_word_panel_of_a_missing_word_is_not_found(): void
    {
        $this->createVerses();

        $this->get('/WLC/szo/GEN/1/1/9')->assertNotFound();
        $this->get('/WLC/szo/GEN/9/1/0')->assertNotFound();
    }

    public function test_dictionary_can_be_searched_in_several_ways(): void
    {
        $this->createWord('1254a', 'teremt');
        HebrewWord::factory()->create(['strong' => '7965', 'lemma' => 'שָׁלוֹם', 'consonants' => 'שלום', 'transliteration' => 'šālôm', 'normalized' => 'salom', 'gloss' => 'completeness']);
        HebrewWord::factory()->create(['strong' => '9', 'lemma' => 'אֲבֵדָה', 'transliteration' => 'ʾăbēdâ', 'verse_count' => 0]);

        $this->get('/heber-szotar')
            ->assertSee('<title>Bibliai héber–magyar szótár online</title>', false)
            ->assertSee('<h1 class="h2">Bibliai héber–magyar szótár</h1>', false);
        $this->get('/heber-szotar')->assertOk()->assertSee('šālôm')->assertSee('teremt')->assertDontSee('ʾăbēdâ');
        foreach (['shalom', 'Salóm', 'שלום', 'שָׁל', 'H7965'] as $filter) {
            $this->get('/heber-szotar/filter?q='.urlencode($filter))->assertOk()->assertSee('šālôm')->assertDontSee('teremt');
        }
        $this->get('/heber-szotar/filter?q=TEREM')->assertOk()->assertSee('teremt')->assertDontSee('šālôm');
        $this->get('/heber-szotar/filter?q=%25')->assertOk()->assertSee('Nincs a szűrésnek megfelelő szó.');
    }

    public function test_occurrences_are_listed_with_the_translation(): void
    {
        $this->createVerses();
        $word = $this->createWord('1254a', 'teremt');
        $word->hebrewVerses()->attach(HebrewVerse::query()->where('chapter', 2)->pluck('id'));

        $response = $this->get('/heber-szotar/1254a')->assertOk();

        $response->assertHeader('X-Robots-Tag', 'noindex');
        $response->assertSee('3 vers');
        $response->assertSee('teremt: magyarázat');
        $response->assertSee('href="'.route('hebrewText.show', 'Ter2,3').'"', false);
        $response->assertSee('/TESTTRANS/Ter 2,3');
        $response->assertSee('clickable-greek matched" data-usx="GEN" data-chapter="2" data-verse="3" data-i="1"', false);
        $this->get('/heber-szotar/99999')->assertNotFound();
    }

    public function test_verse_popover_shows_the_hebrew_text_of_the_verse(): void
    {
        $this->createVerses();

        $html = $this->get('/ai-tool/TESTTRANS/Ter 2,3')->assertOk()->json();
        $this->assertStringContainsString('data-usx="GEN" data-chapter="2" data-verse="3" data-i="0"', $html);
        $this->assertStringContainsString('Kattints a héber szavakra', $html);
        $this->assertStringNotContainsString('clickable-greek', $html);

        config(['hebrew.enabled' => false]);
        $this->assertStringNotContainsString('hebrewWord', $this->get('/ai-tool/TESTTRANS/Ter 2,3')->assertOk()->json());
    }

    public function test_nothing_links_to_the_hebrew_pages_until_they_are_switched_on(): void
    {
        $this->createVerses();

        $this->get('/')->assertSee('Héber Biblia (Ószövetség)');
        $this->get('/forditasok')->assertSee('A héber szövegforrás')->assertSee('Original work of the Open Scriptures Hebrew Bible');
        $this->get('/sitemap.xml')->assertSee(url('/WLC/Ter2'))->assertSee(url('/heber-szotar'))->assertSee(url('/heber-olvasas'));

        config(['hebrew.enabled' => false]);
        Cache::flush();

        $this->get('/')->assertDontSee('Héber Biblia');
        $this->get('/forditasok')->assertDontSee('héber szövegforrás');
        $this->get('/sitemap.xml')->assertDontSee('/WLC')->assertDontSee('heber-szotar')->assertDontSee('heber-olvasas');
        $this->get('/WLC/Ter2')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/heber-szotar')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    }
}
