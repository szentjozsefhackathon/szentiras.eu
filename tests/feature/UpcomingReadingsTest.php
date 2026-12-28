<?php

namespace SzentirasHu\Test;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Service\FamousPassage\UpcomingReadingsService;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class UpcomingReadingsTest extends FastDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake([
            '*2027-01-03.json' => Http::response(['celebration' => [[
                'celebrationKey' => 0,
                'level' => 6,
                'name' => 'Vasárnap',
                'parts' => [
                    ['short_title' => 'olvasmány', 'ref' => 'Ter 2,3-4', 'teaser' => 'Pihenés'],
                    ['short_title' => 'zsoltár', 'ref' => 'Zsolt 8,4-5'],
                    [
                        ['short_title' => 'evangélium', 'ref' => 'Jn 1,1-18'],
                        ['short_title' => 'evangélium', 'ref' => 'Jn 1,1-5.9-14', 'cause' => 'rövidebb'],
                    ],
                ],
            ]]]),
            '*2027-01-04.json' => Http::response(['celebration' => [['celebrationKey' => 0, 'level' => 13, 'name' => 'Hétfő', 'parts' => []]]]),
            '*2027-01-05.json' => Http::response('', 404),
        ]);
    }

    public function test_lists_the_readings_of_sundays_and_feasts_with_their_pages(): void
    {
        $passage = FamousPassage::factory()->pericope()->create(['reference' => 'Ter 2,3-4']);

        $upcoming = app(UpcomingReadingsService::class)->feastsAndSundays(CarbonImmutable::parse('2027-01-03'), 3);

        $this->assertCount(1, $upcoming);
        $this->assertSame('Vasárnap', $upcoming[0]['name']);
        $this->assertSame(['Ter 2,3-4', 'Jn 1,1-18', 'Jn 1,1-5.9-14'], array_column($upcoming[0]['readings'], 'reference'));
        $this->assertTrue($passage->is($upcoming[0]['readings'][0]['passage']));
        $this->assertNull($upcoming[0]['readings'][1]['passage']);
    }

    public function test_command_shows_which_readings_have_no_page(): void
    {
        $this->artisan('szentiras:upcoming-readings', ['--from' => '2027-01-03', '--days' => 3])
            ->expectsOutputToContain('Jn 1,1-18')
            ->assertSuccessful();
    }
}
