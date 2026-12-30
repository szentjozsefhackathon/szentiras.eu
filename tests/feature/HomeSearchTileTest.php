<?php

namespace SzentirasHu\Test;

use SzentirasHu\Test\Common\FastDatabaseTestCase;

class HomeSearchTileTest extends FastDatabaseTestCase
{
    public function test_search_tile_describes_each_search_type(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Szavak, kifejezések vagy igehely (pl. Jn 3,16) a teljes Bibliában');
        $response->assertSeeInOrder(['Részletes keresés', 'fordítás és könyv szerint szűrve']);
        $response->assertSeeInOrder(['MI keresés', 'Pontos szöveg nélkül is', 'az Egyház tanítását is figyelembe véve']);
    }

    public function test_the_menu_has_its_search_on_the_home_page_too(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSeeInOrder(['class="site-sidebar"', 'site-left-column-wide-only', 'id="quickSearchForm"', 'class="site-content"', 'class="home-search-form"'], false);
        $this->assertSame(1, substr_count((string) $response->getContent(), 'id="quickSearch"'));
        $this->get('/tervek')->assertOk()->assertDontSee('site-left-column-wide-only');
    }

    public function test_home_page_title_and_description_target_online_bible_searches(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<title>Biblia online – a Szentírás katolikus és protestáns fordításokban</title>', false);
        $response->assertSee('<meta name="description" content="Olvasd és keresd a Bibliát online, ingyen:', false);
    }

    public function test_home_page_cards_show_paintings_that_browsers_can_keep(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('A legsokoldalúbb online Biblia</span>', false);
        $response->assertDontSee('legkorszerűbb');
        foreach (['olvasas', 'kereses', 'ujszovetseg', 'oszovetseg', 'zsoltarok', 'forditasok', 'tovabbiak'] as $picture) {
            $this->assertMatchesRegularExpression("~/build/assets/{$picture}-[\\w-]{8}\\.webp\"~", (string) $response->getContent());
        }
        $this->assertStringContainsString('Request_URI "^/build/assets/.+\\.(webp', (string) file_get_contents(public_path('.htaccess')));
    }

    public function test_home_page_lists_every_book_of_both_testaments(): void
    {
        $response = $this->get('/');

        $path = '/'.config('settings.defaultTranslationAbbrev');
        foreach (['Mt' => 'Máté', 'Jel' => 'Jelenések könyve', 'Ter' => 'Teremtés', '2Mak' => '2. Makkabeusok'] as $abbrev => $name) {
            $response->assertSee("<li><a href=\"{$path}/{$abbrev}\">{$name}</a></li>", false);
        }
        $this->assertSame(27 + 46, preg_match_all("~<li><a href=\"{$path}/[^\"]+\">~", (string) $response->getContent()));
    }

    public function test_chapter_selector_has_its_back_button_after_the_three_steps(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['data-step="corpus"', 'Újszövetség', 'Ószövetség', 'data-step="book"', 'data-step="chapter"', 'quick-chapter-back invisible'], false);
    }

    public function test_search_tile_shows_the_search_type_buttons_on_every_screen_size(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('d-none d-md-block text-center', false);
        $response->assertDontSee('title="MI keresés"', false);
    }

    public function test_youtube_channel_is_linked_from_the_menu_the_home_page_and_the_footer(): void
    {
        $link = 'href="https://www.youtube.com/@szentiraseu"';

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSeeInOrder(['<nav', $link, 'További lehetőségek', $link, '<footer>', $link], false);

        $info = $this->get('/info');
        $info->assertOk();
        $info->assertSeeInOrder(['<nav', $link, '<footer>', $link], false);
    }

    public function test_news_announces_the_renewed_meaning_search(): void
    {
        $response = $this->get('/info');

        $response->assertOk();
        $response->assertSee('2026. 11. 04.');
        $response->assertSee('Megújult az <strong><a href="/ai-search">MI keresés</a></strong>', false);
        $response->assertSee('egyházi tanítást');
        $response->assertSee('nem emlékszel a pontos szövegre');
    }
}
