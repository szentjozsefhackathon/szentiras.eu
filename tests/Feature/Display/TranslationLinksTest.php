<?php

namespace Tests\Feature\Display;

use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Entity\Verse;
use SzentirasHu\Data\TranslationNames;
use SzentirasHu\Models\GreekVerse;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

/**
 * The seeded TESTTRANS has verses in Genesis 2 and 50, TESTTRANS2 gets its verses here.
 */
class TranslationLinksTest extends FastDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $gnt = Translation::query()->where('abbrev', 'GNT')->firstOrFail();
        config([
            'settings.enabledTranslations' => [1001, 1002, $gnt->id],
            'settings.defaultTranslationAbbrev' => 'TESTTRANS',
            'translations.definitions.TESTTRANS2' => ['id' => 1002] + config('translations.definitions.TESTTRANS'),
            'translations.ids.1002' => 'TESTTRANS2',
            'translations.ids.'.$gnt->id => 'GNT',
            'hebrew.enabled' => true,
            'hebrew.versification.TESTTRANS' => [],
        ]);
        Cache::flush();

        $this->createVerse(1002, 99201, 'GEN', 2, 3);
        HebrewVerse::factory()->create(['chapter' => 2, 'verse' => 3]);
    }

    private function createVerse(int $translationId, int $bookId, string $usxCode, int $chapter, int $number): void
    {
        $verse = new Verse;
        $verse->trans = $translationId;
        $verse->gepi = "{$translationId}{$bookId}{$chapter}{$number}";
        $verse->usx_code = $usxCode;
        $verse->book_id = $bookId;
        $verse->chapter = $chapter;
        $verse->numv = $number;
        $verse->tip = 6;
        $verse->verse = 'vers';
        $verse->verseroot = 'vers';
        $verse->ido = '2025-02-05';
        $verse->save();
    }

    private function assertHasButton(TestResponse $response, string $abbreviation, string $link): void
    {
        $this->assertMatchesRegularExpression(
            '~<a [^>]*href="'.preg_quote($link, '~').'"[^>]* data-translation="'.preg_quote($abbreviation, '~').'"~',
            $response->getContent(),
        );
    }

    private function assertHasNoButton(TestResponse $response, string $abbreviation): void
    {
        $response->assertDontSee("data-translation=\"{$abbreviation}\"", false);
        $response->assertDontSee('fordításban nem elérhető');
    }

    public function test_old_testament_text_links_to_the_hebrew_text_and_not_to_the_greek(): void
    {
        $response = $this->get('/TESTTRANS/Ter2,3')->assertOk();

        $this->assertHasButton($response, 'TESTTRANS2', '/TESTTRANS2/1Móz2,3');
        $this->assertHasButton($response, 'WLC', '/WLC/Ter2,3');
        $this->assertHasNoButton($response, 'GNT');
        $response->assertSee('compare=TESTTRANS2', false)->assertDontSee('compare=WLC', false);
    }

    public function test_the_switcher_says_which_text_is_shown_by_its_name(): void
    {
        $this->get('/TESTTRANS/Ter2')->assertOk()
            ->assertSee('aria-label="Fordítás: TESTTRANS. Másik választása"', false)
            ->assertSee('aria-label="Fordítások összehasonlítása"', false)
            ->assertSee('data-translation="TESTTRANS" aria-current="true"', false);
        $this->get('/TESTTRANS/Ter50')->assertOk()->assertDontSee('Fordítások összehasonlítása');

        $link = ['id' => 1, 'link' => 'X/Mt5', 'comparable' => true];
        $groups = TranslationNames::groupLinks([['abbrev' => 'GNT'] + $link, ['abbrev' => 'UJ'] + $link, ['abbrev' => 'SZIT'] + $link]);
        $this->assertSame(['Katolikus', 'Eredeti nyelven', 'Egyéb'], array_column($groups, 'name'));
        $this->assertSame('Szent István Társulat', $groups[0]['items'][0]['name']);
        $this->assertSame('UJ', $groups[2]['items'][0]['name']);
    }

    public function test_book_page_links_to_the_hebrew_book(): void
    {
        $response = $this->get('/TESTTRANS/Ter')->assertOk();

        $this->assertHasButton($response, 'WLC', '/WLC/Ter');
        $this->assertHasNoButton($response, 'GNT');
    }

    public function test_translations_without_the_book_chapter_or_verse_have_no_button(): void
    {
        foreach (['Kiv1', 'Ter50', 'Ter2,4'] as $reference) {
            $this->assertHasNoButton($this->get("/TESTTRANS/{$reference}")->assertOk(), 'TESTTRANS2');
        }
    }

    public function test_hebrew_link_is_missing_without_the_text_or_when_switched_off(): void
    {
        $this->assertHasNoButton($this->get('/TESTTRANS/Ter50')->assertOk(), 'WLC');

        config(['hebrew.versification.TESTTRANS' => ['GEN 2' => [[3, 3, null]]]]);
        $this->assertHasNoButton($this->get('/TESTTRANS/Ter2,3')->assertOk(), 'WLC');

        config(['hebrew.enabled' => false, 'hebrew.versification.TESTTRANS' => []]);
        $this->assertHasNoButton($this->get('/TESTTRANS/Ter2,3')->assertOk(), 'WLC');
    }

    public function test_hebrew_link_opens_the_chapter_when_the_verse_numbers_differ(): void
    {
        config(['hebrew.versification.TESTTRANS' => ['GEN 2' => [[3, 3, 1]]]]);
        $this->assertHasButton($this->get('/TESTTRANS/Ter2,3')->assertOk(), 'WLC', '/WLC/Ter2');

        $this->assertHasButton($this->get('/TESTTRANS2/1Móz2,3')->assertOk(), 'WLC', '/WLC/Ter2');
    }

    public function test_new_testament_text_links_to_the_greek_text_only(): void
    {
        $book = new Book;
        $book->forceFill([
            'order' => 200, 'abbrev' => 'Mt', 'name' => 'Máté', 'link' => 'Mt', 'old_testament' => 0, 'usx_code' => 'MAT', 'translation_id' => 1001,
        ])->save();
        $this->createVerse(1001, $book->id, 'MAT', 1, 1);
        (new GreekVerse)->forceFill([
            'source' => 'test', 'gepi' => 'MAT.1.1', 'usx_code' => 'MAT', 'chapter' => 1, 'verse' => 1, 'text' => 'Βιβλος', 'json' => '[]',
            'strongs' => '', 'strong_transliterations' => '', 'strong_normalizations' => '',
        ])->save();

        $response = $this->get('/TESTTRANS/Mt1')->assertOk();

        $this->assertHasButton($response, 'GNT', '/GNT/Mt1');
        $response->assertSee('Görög Újszövetség, szavanként magyarázva</a>', false);
        $this->assertHasNoButton($response, 'WLC');
        $this->assertHasNoButton($response, 'TESTTRANS2');
    }

    public function test_hebrew_chapter_links_to_the_translations_that_have_it(): void
    {
        config(['hebrew.versification.TESTTRANS2' => null]);
        HebrewVerse::factory()->create(['chapter' => 50, 'verse' => 9]);

        $response = $this->get('/WLC/Ter2,3')->assertOk();
        $this->assertHasButton($response, 'TESTTRANS', '/TESTTRANS/Ter2,3');
        $this->assertHasButton($response, 'TESTTRANS2', '/TESTTRANS2/1Móz2');
        $this->assertHasNoButton($response, 'GNT');
        $this->assertMatchesRegularExpression('~data-translation="WLC" aria-current="true"~', $response->getContent());

        $response = $this->get('/WLC/Ter50')->assertOk();
        $this->assertHasButton($response, 'TESTTRANS', '/TESTTRANS/Ter50');
        $this->assertHasNoButton($response, 'TESTTRANS2');
    }

    private function createPsalms(): void
    {
        config(['translations.definitions.TESTTRANS2.numberingScheme' => 'vulgata']);
        foreach ([99101 => 'Zsolt', 99201 => 'Zsolt'] as $bookId => $abbreviation) {
            Book::query()->whereKey($bookId)->update(['usx_code' => 'PSA', 'abbrev' => $abbreviation]);
        }
        Verse::query()->whereIn('book_id', [99101, 99201])->delete();
        $this->createVerse(1001, 99101, 'PSA', 22, 1);
        $this->createVerse(1001, 99101, 'PSA', 23, 1);
        $this->createVerse(1002, 99201, 'PSA', 22, 1);
        $this->createVerse(1002, 99201, 'PSA', 23, 1);
        Verse::query()->where('trans', 1002)->where('chapter', 22)->update(['verse' => 'Az Úr igazgat engem']);
        HebrewVerse::factory()->create(['usx_code' => 'PSA', 'gepi' => 'PSA_23_1', 'chapter' => 23, 'verse' => 1]);
    }

    public function test_buttons_convert_the_number_of_the_psalm(): void
    {
        $this->createPsalms();

        $this->assertHasButton($this->get('/TESTTRANS/Zsolt23,1')->assertOk(), 'TESTTRANS2', '/TESTTRANS2/Zsolt22,1');
        $response = $this->get('/TESTTRANS2/Zsolt22')->assertOk();
        $this->assertHasButton($response, 'TESTTRANS', '/TESTTRANS/Zsolt23');
        $this->assertHasButton($response, 'WLC', '/WLC/Zsolt23');
        $this->assertHasButton($this->get('/WLC/Zsolt23')->assertOk(), 'TESTTRANS2', '/TESTTRANS2/Zsolt22');
    }

    public function test_parallel_reading_pairs_the_same_psalm(): void
    {
        $this->createPsalms();

        $this->get('/TESTTRANS/Zsolt23?compare=TESTTRANS2')->assertOk()->assertSee('Az Úr igazgat engem');
        $this->get('/TESTTRANS/Zsolt22?compare=TESTTRANS2')->assertOk()->assertDontSee('Az Úr igazgat engem');
    }
}
