<?php

namespace SzentirasHu\Test\Kaldi1626;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Service\Sitemap\SitemapGenerator;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

/**
 * The seeded TESTTRANS translation has the verses 3 and 4 of the second chapter of Genesis, which
 * stands here for a book of the New Testament.
 */
class Kaldi1626PagesTest extends FastDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['kaldi1626.enabled' => true, 'kaldi1626.books' => ['Ter' => 'GEN'], 'kaldi1626.versification' => ['TESTTRANS' => []]]);
    }

    private function createVerses(): void
    {
        foreach ([[1, 1], [2, 3], [2, 4], [3, 1]] as [$chapter, $verse]) {
            Kaldi1626Verse::factory()->create(['usx_code' => 'GEN', 'chapter' => $chapter, 'verse' => $verse]);
        }
    }

    public function test_pages_are_missing_until_the_text_is_imported(): void
    {
        $this->get('/kaldi-1626')->assertNotFound();
    }

    public function test_landing_page_lists_the_books_and_names_the_sources(): void
    {
        $this->createVerses();

        $this->get('/kaldi-1626')
            ->assertOk()
            ->assertSee('href="/kaldi-1626/Ter"', false)
            ->assertSee('https://github.com/nytud/parallelbible')
            ->assertSee('CC BY-SA 4.0')
            ->assertSee('https://real-r.mtak.hu/736/')
            ->assertDontSee('kaldi1626SpellingToggle', false)
            ->assertDontSee('kaldi1626Normalized', false)
            ->assertDontSee('<meta name="robots" content="noindex">', false);
    }

    public function test_landing_page_shows_the_title_page_and_shares_it(): void
    {
        $this->createVerses();

        $this->get('/kaldi-1626')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('img/kaldi-1626.jpg').'">', false)
            ->assertSee('alt="Az 1626-os Káldi-Biblia metszett címlapja"', false)
            ->assertDontSee('Lapozz bele');
        $this->assertFileExists(public_path('img/kaldi-1626.jpg'));
    }

    public function test_landing_page_opens_chapters_beside_the_printed_pages(): void
    {
        config(['kaldi1626.books' => ['Mt' => 'MAT']]);
        Book::query()->where('abbrev', 'Kiv')->update(['usx_code' => 'MAT']);
        $this->createVerses();

        $this->get('/kaldi-1626')
            ->assertOk()
            ->assertSee(route('kaldi1626.show', 'Mt1').'?compare=oldalkep', false)
            ->assertSee(route('kaldi1626.page', ['page' => 901]), false)
            ->assertDontSee(route('kaldi1626.show', 'Jn1').'?compare=oldalkep', false);
    }

    public function test_a_chapter_has_both_spellings_and_navigation(): void
    {
        $this->createVerses();

        $this->get('/kaldi-1626/Ter2')
            ->assertOk()
            ->assertSee('<span class="kaldi1626Original">KEzdetben vala az íge, és az íge Iſtennél vala.</span>', false)
            ->assertSee('<span class="kaldi1626Normalized">Kezdetben vala az ige', false)
            ->assertSee('id="v3"', false)
            ->assertDontSee('id="v1"', false)
            ->assertSee(route('kaldi1626.show', 'Ter1'))
            ->assertSee(route('kaldi1626.show', 'Ter3'))
            ->assertSee('<link rel="canonical" href="'.route('kaldi1626.show', 'Ter2').'" />', false)
            ->assertDontSee('compareGrid', false);
    }

    public function test_unknown_books_and_chapters_are_missing(): void
    {
        $this->createVerses();

        foreach (['Ter9', 'Kiv1', 'nincsilyen'] as $reference) {
            $this->get("/kaldi-1626/{$reference}")->assertNotFound();
        }
    }

    public function test_a_translation_is_shown_beside_the_text(): void
    {
        $this->createVerses();

        $response = $this->get('/kaldi-1626/Ter2?compare=TESTTRANS')->assertOk()->assertSee('compareGrid', false);

        $this->assertSame(['v3' => ['3'], 'v4' => ['4']], $this->pairedVerses((string) $response->getContent()));
    }

    /**
     * @return array<string, array{list<array{int, int, ?int}>, array<string, list<string>>}>
     */
    public static function versifications(): array
    {
        return [
            'two verses are one in 1626' => [[[4, 4, -1]], ['v3' => ['3', '4'], 'v4' => []]],
            'another order' => [[[3, 3, 1], [4, 4, -1]], ['v3' => ['4'], 'v4' => ['3']]],
            'no counterpart' => [[[3, 3, null]], ['v3' => [], 'v4' => ['4']]],
        ];
    }

    /**
     * @param  list<array{int, int, ?int}>  $exceptions
     * @param  array<string, list<string>>  $expected
     */
    #[DataProvider('versifications')]
    public function test_verses_divided_otherwise_are_paired_by_the_configuration(array $exceptions, array $expected): void
    {
        config(['kaldi1626.versification' => ['TESTTRANS' => ['GEN 2' => $exceptions]]]);
        $this->createVerses();

        $response = $this->get('/kaldi-1626/Ter2?compare=TESTTRANS')->assertOk();

        $this->assertSame($expected, $this->pairedVerses((string) $response->getContent()));
    }

    public function test_the_photographs_stand_beside_the_verses_that_begin_on_them(): void
    {
        config(['kaldi1626.page_starts' => ['GEN' => [901 => [1, 1], 902 => [2, 4], 903 => [3, 1]]]]);
        $this->createVerses();

        $html = (string) $this->get('/kaldi-1626/Ter2?compare=oldalkep')
            ->assertOk()
            ->assertSee('Ráth 122')
            ->assertSee('href="'.route('kaldi1626.show', 'Ter3').'?compare=oldalkep"', false)
            ->getContent();

        preg_match_all('~id="v(\d+)"|<img src="[^"]*kaldi-1626-oldal/(\d+)\.jpg~', $html, $matches);
        $this->assertSame(['3', '901', '4', '902'], array_values(array_filter(array_map(
            static fn (string $verse, string $page): string => $verse.$page, $matches[1], $matches[2],
        ))));
    }

    public function test_books_without_photographs_have_the_text_only(): void
    {
        config(['kaldi1626.page_starts' => []]);
        $this->createVerses();

        $this->get('/kaldi-1626/Ter2?compare=oldalkep')->assertOk()->assertDontSee('Oldalkép')->assertDontSee('kaldi1626PageImage', false);
    }

    public function test_the_photographs_are_stored_in_a_smaller_size_and_hidden_from_robots(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local', 'kaldi1626.page_starts' => ['GEN' => [901 => [1, 1]]]]);
        $this->artisan('szentiras:import-kaldi-1626-pages')->assertFailed();

        Storage::disk('local')->put('kaldi1626/pages/901.jpg', (string) UploadedFile::fake()->image('901.jpg', 1665, 2465)->getContent());
        $this->artisan('szentiras:import-kaldi-1626-pages')->assertSuccessful();

        $response = $this->get('/kaldi-1626-oldal/901.jpg')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertSame(1100, getimagesizefromstring((string) $response->getContent())[0] ?? null);
        $this->get('/kaldi-1626-oldal/902.jpg')->assertNotFound();
    }

    public function test_an_unknown_translation_is_ignored(): void
    {
        $this->createVerses();

        $this->get('/kaldi-1626/Ter2?compare=NINCS')->assertOk()->assertDontSee('compareGrid', false);
    }

    public function test_the_landing_page_explains_the_long_s(): void
    {
        $this->createVerses();

        $this->get('/kaldi-1626')->assertOk()->assertSee('az s betű régi alakja, nem f és nem kettőzött s');
    }

    public function test_the_menu_and_the_home_page_link_the_page_when_switched_on(): void
    {
        $this->createVerses();
        $menuItem = 'Káldi-Biblia, 1626</a></li>';

        $this->get('/')->assertOk()->assertSee($menuItem, false)->assertSee('home-card-kaldi', false);

        config(['kaldi1626.enabled' => false]);

        $this->get('/')->assertOk()->assertDontSee($menuItem, false)->assertDontSee('home-card-kaldi', false);
    }

    public function test_the_pages_are_hidden_from_search_engines_while_switched_off(): void
    {
        $this->createVerses();
        $this->assertStringContainsString('/kaldi-1626/Ter2</loc>', app(SitemapGenerator::class)->generate());

        config(['kaldi1626.enabled' => false]);

        $this->get('/kaldi-1626/Ter2')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        $this->assertStringNotContainsString('kaldi-1626', app(SitemapGenerator::class)->generate());
    }

    public function test_the_chapter_of_a_translation_links_to_the_same_chapter_of_1626(): void
    {
        $link = 'href="'.route('kaldi1626.show', 'Ter2').'"';
        $this->get('/TESTTRANS/Ter2')->assertOk()->assertDontSee($link, false);

        $this->createVerses();
        $this->get('/TESTTRANS/Ter2')->assertOk()->assertSee($link, false);

        config(['kaldi1626.enabled' => false]);
        $this->get('/TESTTRANS/Ter2')->assertOk()->assertDontSee($link, false);
    }

    /**
     * @return array<string, list<string>> The numbers of the translated verses by the cells of 1626
     */
    private function pairedVerses(string $html): array
    {
        preg_match_all('~<div id="(v\d+)" class="compareCell">.*?</div>\s*<div class="compareCell compareCol-secondary">(.*?)</div>~s', $html, $cells, PREG_SET_ORDER);
        $pairs = [];
        foreach ($cells as [, $id, $translated]) {
            preg_match_all('~<sup[^>]*>(\d+)</sup>~', $translated, $numbers);
            $pairs[$id] = $numbers[1];
        }

        return $pairs;
    }
}
