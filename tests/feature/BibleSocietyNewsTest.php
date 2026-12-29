<?php

namespace SzentirasHu\Test;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SzentirasHu\Test\Common\TestCase;

class BibleSocietyNewsTest extends TestCase
{
    private const URL = '/api/bible-society-news';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->travelTo('2026-12-29 12:00:00');
    }

    public function test_fragment_lists_the_five_latest_news_and_is_cached_for_an_hour(): void
    {
        Http::fake(['bibliatarsulat.hu/*' => Http::response($this->feed(['Első <hír>', 'Hír 2', 'Hír 3', 'Hír 4', 'Hír 5', 'Hír 6']))]);

        $response = $this->get(self::URL)->assertOk()
            ->assertSee('Első <hír>')
            ->assertSee('https://bibliatarsulat.hu/hir-1/', false)
            ->assertSee('1 napja')
            ->assertSee('Hír 5')
            ->assertDontSee('Hír 6');

        $this->assertStringContainsString('s-maxage=3600', $response->headers->get('Cache-Control'));
        $this->get(self::URL)->assertOk();
        Http::assertSentCount(1);
    }

    public function test_command_replaces_the_stored_news(): void
    {
        Http::fakeSequence()->push($this->feed(['Régi hír']))->push($this->feed(['Új hír']));

        $this->artisan('szentiras:fetch-bible-society-news')->assertSuccessful();
        $this->get(self::URL)->assertSee('Régi hír');
        $this->artisan('szentiras:fetch-bible-society-news')->assertSuccessful();
        $this->get(self::URL)->assertSee('Új hír')->assertDontSee('Régi hír');
    }

    public function test_failed_downloads_keep_the_previous_news(): void
    {
        Http::fakeSequence()
            ->push($this->feed(['Megmaradó hír']))
            ->push('hiba', 500)
            ->push('ez nem XML')
            ->whenEmpty(fn () => throw new ConnectionException('timeout'));

        $this->artisan('szentiras:fetch-bible-society-news')->assertSuccessful();
        for ($i = 0; $i < 3; $i++) {
            $this->artisan('szentiras:fetch-bible-society-news')->assertFailed();
        }

        $this->get(self::URL)->assertOk()->assertSee('Megmaradó hír');
    }

    public function test_without_news_the_answer_is_empty_uncached_and_not_retried_at_once(): void
    {
        Http::fake(['bibliatarsulat.hu/*' => Http::response('hiba', 500)]);

        $response = $this->get(self::URL)->assertNoContent();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get(self::URL)->assertNoContent();
        Http::assertSentCount(1);

        $this->travel(11)->minutes();
        $this->get(self::URL)->assertNoContent();
        Http::assertSentCount(2);
    }

    public function test_links_with_other_schemes_are_left_out(): void
    {
        Http::fake(['bibliatarsulat.hu/*' => Http::response(str_replace('https://bibliatarsulat.hu/hir-1/', 'javascript:alert(1)', $this->feed(['Rossz', 'Jó hír'])))]);

        $this->get(self::URL)->assertSee('Jó hír')->assertDontSee('javascript:', false);
    }

    public function test_only_ruf_pages_have_the_box_and_they_do_not_download_the_news(): void
    {
        Http::fake();

        foreach (['RUF' => true, 'RUF/Mt5' => true, 'RUFX' => false, 'KNB/Mt5' => false] as $path => $hasBox) {
            $this->app->instance('request', \Illuminate\Http\Request::create("/{$path}"));
            $html = view('layout')->render();
            $this->assertSame($hasBox ? 2 : 0, substr_count($html, 'class="bible-society-news"'), $path);
        }

        Http::assertNothingSent();
    }

    /**
     * @param list<string> $titles
     */
    private function feed(array $titles): string
    {
        $items = '';
        foreach ($titles as $index => $title) {
            $number = $index + 1;
            $date = now()->subDays($number)->toRssString();
            $items .= '<item><title>'.htmlspecialchars($title, ENT_XML1)."</title><link>https://bibliatarsulat.hu/hir-{$number}/</link><pubDate>{$date}</pubDate></item>";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?><rss version=\"2.0\"><channel>{$items}</channel></rss>";
    }
}
