<?php

namespace SzentirasHu\Test;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\DailyReading;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\Editor\EditorService;
use SzentirasHu\Service\FamousPassage\PericopePageService;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

/**
 * The seeded test text is TESTTRANS "Ter 2,3-4": "verse 100100200300" and "verse 100100200400".
 */
class PericopePageTest extends FastDatabaseTestCase
{
    /**
     * @param array<string, mixed> $attributes
     */
    private function createPericope(array $attributes = []): FamousPassage
    {
        $passage = FamousPassage::factory()->pericope()->create(['slug' => 'pihenes', 'name' => 'A pihenés', 'reference' => 'Ter 2,3-4', ...$attributes]);
        $picture = Picture::factory()->create();
        app(PericopePageService::class)->replaceContent($passage, [
            ['placement' => 'before', 'text_side' => 'right', 'picture_id' => $picture->id, 'reference' => 'Ter 2,3', 'excerpt' => '100100200300'],
            ['placement' => 'after', 'text_side' => 'bottom', 'body' => 'Így folytatódik:', 'reference' => 'Ter 50,9'],
        ], [
            ['kind' => 'fact', 'title' => 'A könyv', 'body' => 'Tény a könyvről.'],
            ['kind' => 'fact', 'chapter' => 2, 'verse' => 3, 'phrase' => '100200300', 'title' => 'A szám', 'body' => 'Tény a számról.', 'source' => 'Forrásmű', 'picture_id' => $picture->id],
            ['kind' => 'quotation', 'chapter' => 2, 'verse' => 4, 'phrase' => 'verse', 'title' => 'Párhuzam', 'reference' => 'Ter 50,9'],
        ]);

        return $passage;
    }

    public function test_page_shows_the_pictures_quotations_and_the_linked_text(): void
    {
        $passage = $this->createPericope();
        $picture = $passage->scenes()->first()->picture;
        $fact = $passage->notes()->where('title', 'A szám')->first();

        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSee('Próbaünnep')
            ->assertSee('<source media="(max-width: 600px)" srcset="'.$picture->url('small'), false)
            ->assertSee('„100100200300”')
            ->assertSee('Régi Mester: A teremtés, 1500. Képtár, Budapest')
            ->assertSee('<sup>3</sup>verse 100<a class="note-link" href="#jegyzet-'.$fact->id.'">100200300</a>', false)
            ->assertSee('id="jegyzet-'.$fact->id.'"', false)
            ->assertSee('Forrásmű')
            ->assertSee('<a class="note-link note-link-quotation"', false)
            ->assertSee('„verse 100105000900”')
            ->assertSee('<a class="pericope-button" href="/TESTTRANS/Ter2,3-4">Normál nézet</a>', false);
    }

    public function test_page_has_the_menu_of_the_site_and_the_key_verse_in_every_translation(): void
    {
        $this->createPericope(['key_verse' => 'Ter 2,3']);

        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSee('<body class="has-sidebar">', false)
            ->assertSeeInOrder(['class="site-sidebar"', 'id="quickSearchForm"', '<main class="pericope">', 'Ter 2,3 különböző fordításokban', '<strong>TESTTRANS2</strong>'], false)
            ->assertDontSee('class="dropdown-item active"', false);
    }

    public function test_page_has_its_own_address_title_and_share_picture(): void
    {
        $passage = $this->createPericope();

        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSee('<title>A pihenés (Ter 2,3-4) – képekkel és háttérrel</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/szakasz/pihenes').'" />', false)
            ->assertSee('<meta property="og:url" content="'.url('/szakasz/pihenes').'">', false)
            ->assertSee('<meta property="og:image" content="'.$passage->scenes()->first()->picture->url('share').'">', false)
            ->assertSee('<meta property="og:site_name" content="Szentírás.eu">', false)
            ->assertSee('<p class="brand">Szentírás.eu</p>', false);
    }

    public function test_search_engines_may_index_the_page_and_get_its_structured_data(): void
    {
        Http::fake();
        $passage = $this->createPericope();
        $picture = $passage->scenes()->first()->picture;
        $this->app['env'] = 'production';

        $response = $this->get('/szakasz/pihenes')->assertOk()->assertDontSee('name="robots"', false);
        $this->assertFalse($response->headers->has('X-Robots-Tag'));

        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $match));
        [$article, $breadcrumbs] = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
        $this->assertSame('Article', $article['@type']);
        $this->assertSame('A pihenés (Ter 2,3-4)', $article['headline']);
        $this->assertSame(url('/szakasz/pihenes'), $article['url']);
        $this->assertSame($picture->url('share'), $article['image']);
        $this->assertNotEmpty($article['description']);
        $this->assertSame([1, 2, 3], array_column($breadcrumbs['itemListElement'], 'position'));
        $this->assertSame([url('/'), url('/szakaszok-kepekkel'), url('/szakasz/pihenes')], array_column($breadcrumbs['itemListElement'], 'item'));

        $this->get('/szakaszok-kepekkel')
            ->assertOk()
            ->assertDontSee('name="robots"', false)
            ->assertSee('<link rel="canonical" href="'.url('/szakaszok-kepekkel').'" />', false)
            ->assertSee('<meta property="og:image" content="'.$picture->url('share').'">', false);
    }

    public function test_sitemap_lists_the_pictures_of_public_picture_pages(): void
    {
        $passage = $this->createPericope();
        $picture = $passage->scenes()->first()->picture;

        $sitemap = simplexml_load_string((string) $this->get('/sitemap-guides.xml')->assertOk()->getContent());

        $this->assertNotFalse($sitemap);
        $sitemap->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $sitemap->registerXPathNamespace('image', 'http://www.google.com/schemas/sitemap-image/1.1');
        $this->assertSame(
            [$picture->url('large'), $picture->url('small')],
            array_map('strval', (array) $sitemap->xpath('//s:url[s:loc="'.url('/szakasz/pihenes').'"]/image:image/image:loc')),
        );

        $passage->update(['is_illustrated' => false]);
        $this->get('/sitemap-guides.xml')
            ->assertSee('<loc>'.url('/szakasz/pihenes').'</loc>', false)
            ->assertDontSee('<image:image>', false);
    }

    public function test_link_without_translation_opens_the_picture_page(): void
    {
        $this->createPericope();

        foreach (['/Ter 2,3-4', '/Ter%202,3-4', '/Ter2,3–4', '/Ter 2,3-4?fbclid=abc'] as $address) {
            $this->get($address)->assertRedirect(route('famousPassages.show', 'pihenes'));
        }
        $this->assertSame(302, $this->get('/Ter 2,3-4')->getStatusCode());
    }

    public function test_normal_layout_stays_reachable_and_links_to_the_picture_page(): void
    {
        $passage = $this->createPericope();
        $strip = '<a href="'.route('famousPassages.show', 'pihenes').'" class="picture-banner picture-banner-small">';
        $button = '<a href="'.route('famousPassages.show', 'pihenes').'" class="btn btn-primary"><i class="bi bi-image"></i> Képekkel és háttérrel</a>';

        $this->get('/Ter 2,3-4?fullContext')->assertOk();
        $this->get('/TESTTRANS/Ter2,3-4')
            ->assertOk()
            ->assertSeeInOrder([$strip, '<sup>3</sup>'], false)
            ->assertDontSee($button, false)
            ->assertDontSee('A pihenés (Ter 2,3-4): képekkel és háttérrel</a>', false)
            ->assertSee('<meta property="og:image" content="'.$passage->scenes()->first()->picture->url('share').'">', false);
    }

    public function test_a_chapter_shows_the_picture_page_at_the_first_verse_of_the_passage(): void
    {
        $picture = $this->createPericope(['reference' => 'Ter 2,4', 'is_famous' => true])->scenes()->first()->picture;
        $strip = '<a href="'.route('famousPassages.show', 'pihenes').'" class="picture-banner picture-banner-small">';

        $this->get('/TESTTRANS/Ter2')
            ->assertOk()
            ->assertSeeInOrder(['A pihenés (Ter 2,4): képekkel és háttérrel</a>', '<sup>3</sup>', $strip, $picture->url('small'), '<sup>4</sup>'], false)
            ->assertDontSee('Próbaünnep')
            ->assertDontSee('magyarázat és fordítások</a>', false);
        $this->get('/TESTTRANS/Ter50')->assertOk()->assertDontSee('picture-banner', false);
    }

    public function test_a_chapter_with_its_own_picture_page_starts_with_the_large_picture(): void
    {
        $passage = $this->createPericope(['reference' => 'Ter 2']);
        $banner = '<a href="'.route('famousPassages.show', 'pihenes').'" class="picture-banner">';

        $this->get('/TESTTRANS/Ter2')
            ->assertOk()
            ->assertSeeInOrder([$banner, 'fetchpriority="high"', 'A pihenés', '<sup>3</sup>'], false)
            ->assertDontSee('picture-banner-small', false);
        $this->get('/TESTTRANS/Ter2,3-4')
            ->assertOk()
            ->assertSee('class="picture-banner picture-banner-small"', false)
            ->assertDontSee('fetchpriority="high"', false);

        $passage->update(['reference' => 'Ter 2,3-4']);
        $this->get('/TESTTRANS/Ter2')->assertOk()->assertSee($banner, false);
    }

    public function test_a_link_to_the_first_verse_leaves_room_for_the_picture_above_it(): void
    {
        $this->createPericope(['reference' => 'Ter 2,4']);

        $response = $this->get('/TESTTRANS/Ter2')->assertOk();

        $response->assertSee('class="verse-anchor under-picture-banner"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'under-picture-banner"'));
    }

    public function test_part_of_the_passage_leads_to_the_picture_page_without_redirecting(): void
    {
        $this->createPericope();

        $this->get('/Ter 2,3')
            ->assertOk()
            ->assertSeeInOrder(['class="picture-banner picture-banner-small"', '<sup>3</sup>'], false)
            ->assertDontSee('A pihenés (Ter 2,3-4): képekkel és háttérrel</a>', false)
            ->assertDontSee('class="btn btn-primary"><i class="bi bi-image"></i>', false);
    }

    public function test_a_days_readings_show_the_large_picture_above_the_reading_it_belongs_to(): void
    {
        $this->createPericope();

        $this->get('/TESTTRANS/Ter50,9;Ter2,3-4')
            ->assertOk()
            ->assertSeeInOrder(['A pihenés (Ter 2,3-4): képekkel és háttérrel</a>', '<sup>9</sup>', 'class="picture-banner">', 'Próbaünnep', '<sup>3</sup>'], false)
            ->assertDontSee('picture-banner-small', false);
    }

    public function test_comparison_of_translations_lists_the_picture_page_above_the_text(): void
    {
        $this->createPericope();

        $this->get('/TESTTRANS/Ter2?compare=TESTTRANS2')
            ->assertOk()
            ->assertSee('A pihenés (Ter 2,3-4): képekkel és háttérrel</a>', false)
            ->assertDontSee('picture-banner', false);
        $this->get('/TESTTRANS/Ter2,3-4?compare=TESTTRANS2')
            ->assertOk()
            ->assertSee('class="btn btn-primary"><i class="bi bi-image"></i> Képekkel és háttérrel</a>', false)
            ->assertDontSee('picture-banner', false);
    }

    public function test_draft_changes_nothing_for_visitors(): void
    {
        $this->createPericope(['is_active' => false]);

        $this->get('/szakasz/pihenes')->assertNotFound();
        $this->get('/Ter 2,3-4')->assertOk()->assertDontSee('/szakasz/pihenes', false);
        $this->get('/sitemap-guides.xml')->assertDontSee('/szakasz/pihenes', false);

        $this->mock(EditorService::class, function ($mock): void {
            $mock->shouldReceive('currentIsEditor')->andReturn(true);
        });
        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
            ->assertSee('Ez az oldal még nem nyilvános');
    }

    public function test_famous_passage_keeps_its_page_until_the_picture_page_is_published(): void
    {
        $passage = $this->createPericope(['is_famous' => true, 'is_illustrated' => false, 'key_verse' => 'Ter 2,3']);

        $this->get('/szakasz/pihenes')->assertOk()->assertSee('A szöveg <small', false)->assertDontSee('class="scene', false);

        $passage->update(['is_illustrated' => true]);
        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSee('class="scene', false)
            ->assertSee('<title>A pihenés – Isten megpihen – szöveg, képek, magyarázat, fordítások</title>', false)
            ->assertSee('Ter 2,3 különböző fordításokban')
            ->assertSee('<h2>Összefüggés</h2>', false);
    }

    public function test_readings_are_not_listed_among_the_famous_passages(): void
    {
        $this->createPericope();

        $this->get('/')->assertOk()->assertDontSee('Nevezetes szentírási szakaszok</h2>', false);
        $this->get('/TESTTRANS/Ter2')->assertOk()->assertDontSee('magyarázat és fordítások</a>', false);
    }

    public function test_menu_leads_to_the_list_of_public_picture_pages_in_bible_order(): void
    {
        Http::fake();
        $picture = $this->createPericope()->scenes()->first()->picture;
        FamousPassage::factory()->pericope()->create(['slug' => 'kivonulas', 'name' => 'A kivonulás', 'reference' => 'Kiv 1,1', 'usx_code' => 'EXO', 'chapter_from' => 1, 'chapter_to' => 1]);
        FamousPassage::factory()->pericope()->create(['slug' => 'temetes', 'name' => 'A temetés', 'reference' => 'Ter 50,9', 'chapter_from' => 50, 'chapter_to' => 50]);
        FamousPassage::factory()->pericope()->create(['slug' => 'vazlat', 'name' => 'Vázlat', 'reference' => 'Ter 2,4', 'is_active' => false]);
        FamousPassage::factory()->create(['slug' => 'nevezetes', 'name' => 'Csak nevezetes', 'reference' => 'Ter 2,3']);

        $this->get('/tervek')->assertSee('href="'.url('/szakaszok-kepekkel').'"', false);
        $this->get('/szakaszok-kepekkel')
            ->assertOk()
            ->assertSeeInOrder(['A pihenés', 'Ter 2,3-4', 'Próbaünnep', 'A temetés', 'A kivonulás'])
            ->assertSee('src="'.$picture->url('small').'"', false)
            ->assertDontSee('Vázlat')
            ->assertSeeInOrder(['Még kép nélkül', 'Csak nevezetes']);
        $this->get('/sitemap-guides.xml')->assertSee('<loc>'.url('/szakaszok-kepekkel').'</loc>', false);
    }

    public function test_list_without_public_picture_pages_is_empty(): void
    {
        Http::fake();
        $this->createPericope(['is_active' => false]);

        $this->get('/szakaszok-kepekkel')->assertOk()->assertSee('Jelenleg nincs elérhető szakasz.');
        $this->get('/sitemap-guides.xml')->assertDontSee('/szakaszok-kepekkel', false);
    }

    public function test_list_can_be_searched_without_accents_by_name_place_occasion_and_painter(): void
    {
        $this->createPericope(['alternative_names' => ['Isten megpihen']]);
        FamousPassage::factory()->pericope()->create(['slug' => 'kivonulas', 'name' => 'A kivonulás', 'alternative_names' => [], 'reference' => 'Kiv 1,1', 'occasion' => 'Húsvét', 'usx_code' => 'EXO', 'chapter_from' => 1, 'chapter_to' => 1]);

        foreach (['pihenes', 'PIHENÉS a', 'megpihen', 'Ter2,3', 'ter 2', 'próbaunnep', 'regi mester'] as $search) {
            $this->get('/szakaszok-kepekkel?'.http_build_query(['q' => $search]))
                ->assertOk()
                ->assertSee('A pihenés')
                ->assertDontSee('A kivonulás')
                ->assertSee('1 szakasz')
                ->assertDontSee('class="bookHero"', false)
                ->assertSee('<link rel="canonical" href="'.url('/szakaszok-kepekkel').'" />', false);
        }
        $this->get('/szakaszok-kepekkel?q=nincsilyen')->assertOk()->assertSee('Nincs ilyen szakasz.');
        $this->get('/szakaszok-kepekkel?q[]=tomb&csoport[]=tomb')->assertOk()->assertSee('A kivonulás');
    }

    public function test_list_can_be_narrowed_to_feasts(): void
    {
        Http::fake();
        $this->createPericope();
        FamousPassage::factory()->pericope()->create(['slug' => 'kivonulas', 'name' => 'A kivonulás', 'reference' => 'Kiv 1,1', 'occasion' => null, 'usx_code' => 'EXO', 'chapter_from' => 1, 'chapter_to' => 1]);

        $this->get('/szakaszok-kepekkel?csoport=unnepek')
            ->assertOk()
            ->assertSee('csoport=unnepek" aria-current="true"', false)
            ->assertSee('A pihenés')
            ->assertDontSee('A kivonulás');
        $this->get('/szakaszok-kepekkel')->assertSee('A kivonulás')->assertSee('csoport=unnepek', false)->assertDontSee('csoport=evangeliumok', false);
    }

    public function test_list_is_divided_into_pages(): void
    {
        Http::fake();
        foreach (range(1, 13) as $verse) {
            FamousPassage::factory()->pericope()->create(['slug' => "szakasz-{$verse}", 'name' => "Szakasz {$verse}.", 'reference' => "Ter 2,{$verse}"]);
        }

        $this->get('/szakaszok-kepekkel')->assertOk()->assertSee('Szakasz 12.')->assertDontSee('Szakasz 13.')->assertSee('1 / 2');
        foreach ([2, 99] as $page) {
            $this->get("/szakaszok-kepekkel?page={$page}")
                ->assertOk()
                ->assertSee('Szakasz 13.')
                ->assertDontSee('Szakasz 12.')
                ->assertDontSee('class="bookHero"', false)
                ->assertSee('<link rel="canonical" href="'.url('/szakaszok-kepekkel').'?page=2" />', false);
        }
    }

    public function test_list_opens_with_the_page_of_the_next_feast(): void
    {
        Carbon::setTestNow('2026-12-26');
        Http::fake([
            '*/2026-12-27.json' => Http::response(['celebration' => [[
                'celebrationKey' => 0,
                'level' => 5,
                'name' => 'Próbaünnep',
                'parts' => [['short_title' => 'evangélium', 'ref' => 'Ter 50,9']],
            ]]]),
            '*' => Http::response([], 404),
        ]);
        $this->createPericope();
        FamousPassage::factory()->pericope()->create(['slug' => 'temetes', 'name' => 'A temetés', 'reference' => 'Ter 50,9', 'chapter_from' => 50, 'chapter_to' => 50]);

        $this->get('/szakaszok-kepekkel')
            ->assertOk()
            ->assertSeeInOrder(['class="bookHero"', 'December 27., vasárnap', '<h2>A temetés</h2>', 'href="'.url('/szakasz/temetes').'"', 'id="szakaszok"'], false);
    }

    public function test_overlapping_pericopes_link_to_each_other_and_share_their_notes(): void
    {
        $this->createPericope();
        FamousPassage::factory()->pericope()->create(['slug' => 'aldas', 'name' => 'Az áldás', 'reference' => 'Ter 2,3']);

        $this->get('/szakasz/aldas')
            ->assertOk()
            ->assertSeeInOrder(['Kapcsolódó képes oldalak', 'href="'.url('/szakasz/pihenes').'"', 'A pihenés <small>Ter 2,3-4</small>'], false)
            ->assertSee('Tény a számról.')
            ->assertDontSee('Tény a könyvről.')
            ->assertDontSee('Párhuzam');
    }

    public function test_page_leads_on_to_the_nearest_pages_of_the_same_book(): void
    {
        $this->createPericope();
        $create = fn (array $attributes) => FamousPassage::factory()->pericope()->create($attributes);
        $create(['slug' => 'temetes', 'name' => 'A temetés', 'reference' => 'Ter 50,9', 'chapter_from' => 50, 'chapter_to' => 50]);
        $create(['slug' => 'aldas', 'name' => 'Az áldás', 'reference' => 'Ter 2,7']);
        $create(['slug' => 'kivonulas', 'name' => 'A kivonulás', 'reference' => 'Kiv 1,1', 'usx_code' => 'EXO', 'chapter_from' => 1, 'chapter_to' => 1]);

        $this->get('/szakasz/pihenes')
            ->assertOk()
            ->assertSeeInOrder(['Kapcsolódó képes oldalak', 'Az áldás', 'A temetés'])
            ->assertDontSee('A kivonulás');
        $this->get('/szakasz/kivonulas')->assertOk()->assertDontSee('Kapcsolódó képes oldalak');
    }

    public function test_home_page_offers_the_picture_page_of_todays_reading(): void
    {
        $picture = $this->createPericope()->scenes()->first()->picture;
        DailyReading::query()->create([
            'date' => Carbon::today()->toDateString(),
            'celebration_name' => 'Próbaünnep',
            'processed_refs' => ['Ter50,9', 'Ter2,3-4'],
            'raw_parts' => [],
            'status' => DailyReading::STATUS_FETCHED,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('famousPassages.show', 'pihenes').'" class="picture-banner"', false)
            ->assertSeeInOrder([$picture->url('small'), 'Ter 2,3-4, képekkel és háttérrel', 'Mai olvasmányok', 'Próbaünnep', 'pl. 1Kor13,1-13'], false)
            ->assertDontSee('Csendélet Bibliával');
    }

    public function test_home_page_shows_only_the_daily_readings_when_they_have_no_picture_page(): void
    {
        DailyReading::query()->create([
            'date' => Carbon::today()->toDateString(),
            'celebration_name' => 'Próbaünnep',
            'processed_refs' => ['Ter2,3-4'],
            'raw_parts' => [],
            'status' => DailyReading::STATUS_FETCHED,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('picture-banner', false)
            ->assertSeeInOrder(['Mai olvasmányok', 'Próbaünnep', 'pl. 1Kor13,1-13', 'Csendélet Bibliával']);
    }

    public function test_daily_readings_are_named_on_the_reading_page(): void
    {
        DailyReading::query()->create([
            'date' => Carbon::today()->toDateString(),
            'celebration_name' => 'Próbaünnep',
            'processed_refs' => ['Ter2,3', 'Ter2,4'],
            'raw_parts' => [['short_title' => 'olvasmány', 'ref' => 'Ter 2,3'], ['short_title' => 'evangélium', 'ref' => 'Ter 2,4']],
            'status' => DailyReading::STATUS_FETCHED,
        ]);

        $this->get('/TESTTRANS/Ter2,3;Ter2,4')
            ->assertOk()
            ->assertSeeInOrder(['<span class="passage-title">Olvasmány</span> Ter 2,3', '<span class="passage-title">Evangélium</span> Ter 2,4'], false);
        $this->get('/TESTTRANS/Ter2,4;Ter2,3')->assertOk()->assertDontSee('passage-title', false);
    }

    public function test_home_page_has_a_button_for_every_mass_of_the_day(): void
    {
        foreach (['Vigília mise' => 'Ter2,3', 'Ünnepi mise' => 'Ter2,4'] as $name => $reference) {
            DailyReading::query()->create([
                'date' => Carbon::today()->toDateString(),
                'mass_number' => $name === 'Vigília mise' ? 0 : 1,
                'celebration_name' => $name,
                'processed_refs' => [$reference],
                'raw_parts' => [['short_title' => 'evangélium', 'ref' => $reference]],
                'status' => DailyReading::STATUS_FETCHED,
            ]);
        }

        $this->get('/')->assertOk()->assertSeeInOrder(['/TESTTRANS/Ter2,3"', 'Vigília mise', '/TESTTRANS/Ter2,4"', 'Ünnepi mise'], false);
    }

    public function test_picture_files_are_served_without_cookies_and_can_be_cached(): void
    {
        Storage::fake();
        $picture = Picture::factory()->create();
        Storage::put("pictures/{$picture->uuid}/small.jpg", 'jpeg');

        $response = $this->get($picture->url('small'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('max-age=31536000', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());

        $this->get($picture->url('large'))->assertNotFound();
    }
}
