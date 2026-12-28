<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Jobs\FetchDailyReadingJob;
use SzentirasHu\Jobs\QueueDailyReadingCommentariesJob;
use SzentirasHu\Models\DailyReading;
use SzentirasHu\Service\DailyReadingService;
use SzentirasHu\Test\Common\TestCase;

class FetchDailyReadingTest extends TestCase
{
    use RefreshDatabase;

    private array $sampleResponse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sampleResponse = [
            'date' => [
                'ISO' => '2026-03-07',
                'dayOfYear' => '66',
            ],
            'celebration' => [
                [
                    'celebrationKey' => 0,
                    'name' => 'nagyböjti idő 2. hét, szombat',
                    'parts' => [
                        ['short_title' => 'olvasmány', 'ref' => 'Mik 7,14-15.18-20'],
                        ['short_title' => 'zsoltár', 'ref' => 'Zsolt 102,1-2.3-4'],
                        ['short_title' => 'evangélium előtti vers', 'ref' => null],
                        ['short_title' => 'evangélium', 'ref' => 'Lk 15,1-3.11-32'],
                    ],
                ],
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // DailyReadingService tests
    // -------------------------------------------------------------------------

    public function test_service_fetches_and_stores_successful_response(): void
    {
        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $date = new \DateTimeImmutable('2026-03-07');
        $result = $service->fetchAndStore($date);

        $this->assertNotNull($result);
        $this->assertEquals(DailyReading::STATUS_FETCHED, $result->status);
        $this->assertEquals('nagyböjti idő 2. hét, szombat', $result->celebration_name);
        $this->assertNotEmpty($result->processed_refs);
    }

    public function test_service_stores_failed_status_on_http_error(): void
    {
        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response(null, 503),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $result = $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        $this->assertNull($result);
        $this->assertDatabaseHas('daily_readings', [
            'date' => '2026-03-07',
            'status' => DailyReading::STATUS_FAILED,
        ]);
    }

    public function test_service_stores_failed_status_on_connection_error(): void
    {
        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response(null, 404),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $result = $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        $this->assertNull($result);
        $this->assertDatabaseHas('daily_readings', [
            'status' => DailyReading::STATUS_FAILED,
        ]);
    }

    public function test_service_updates_existing_record_on_refetch(): void
    {
        DailyReading::factory()->create([
            'date' => '2026-03-07',
            'status' => DailyReading::STATUS_FAILED,
        ]);

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        $this->assertDatabaseCount('daily_readings', 1);
        $this->assertDatabaseHas('daily_readings', [
            'date' => '2026-03-07',
            'status' => DailyReading::STATUS_FETCHED,
        ]);
    }

    // -------------------------------------------------------------------------
    // cleanRef tests
    // -------------------------------------------------------------------------

    public function test_clean_ref_removes_alternatives_with_colon(): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals('Mik 7,14-15', $service->cleanRef('Mik 7,14-15 vagy: Mik 7,18'));
    }

    public function test_clean_ref_removes_alternatives_without_colon(): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals('Lk 15,1-3', $service->cleanRef('Lk 15,1-3 vagy Lk 15,11-32'));
    }

    public function test_clean_ref_replaces_es_with_dot(): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals('Zsolt 102,1-2.3-4', $service->cleanRef('Zsolt 102,1-2 és 3-4'));
    }

    #[DataProvider('referencesWithLetterLForOne')]
    public function test_clean_ref_replaces_letter_l_typed_for_one(string $ref, string $expected): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals($expected, $service->cleanRef($ref));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function referencesWithLetterLForOne(): array
    {
        return [
            'verse 1' => ['2Sám 12,l-7a.10-17', '2Sám 12,1-7a.10-17'],
            'first digit' => ['Mt 5,l6', 'Mt 5,16'],
            'end of a range' => ['Zsolt 70,3-4a.5-6ab.16-l7', 'Zsolt 70,3-4a.5-6ab.16-17'],
            'two digits' => ['Zsolt 148,1-2.ll-12ab.12c-14a', 'Zsolt 148,1-2.11-12ab.12c-14a'],
            'together with a comma between verses' => ['Zsolt 137,l-2a,2bc-3.7c-8', 'Zsolt 137,1-2a.2bc-3.7c-8'],
            'part of a verse' => ['Eszt 4,17l-18.17k-l', 'Eszt 4,17l-18.17k-l'],
            'book name' => ['Kol 3,1-4', 'Kol 3,1-4'],
        ];
    }

    #[DataProvider('psalmsWithCommasBetweenVerses')]
    public function test_clean_ref_fixes_commas_between_psalm_verses(string $ref, string $expected): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals($expected, $service->cleanRef($ref));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function psalmsWithCommasBetweenVerses(): array
    {
        return [
            'one comma' => ['Zsolt 32,1-2.4-5,18-19', 'Zsolt 32,1-2.4-5.18-19'],
            'several commas and és' => ['Zsolt 88,2-3,4-5,27 és 29', 'Zsolt 88,2-3.4-5.27.29'],
            'after a verse part' => ['Zsolt 17,2-3a,3bc-4.5-6.7', 'Zsolt 17,2-3a.3bc-4.5-6.7'],
            'verse after és' => ['Zsolt 8,2a és 5,6-7.8-9', 'Zsolt 8,2a.5.6-7.8-9'],
            'another psalm after és' => ['Zsolt 36,39a és 102,8', 'Zsolt 36,39a.102,8'],
            'the same psalm after és' => ['Zsolt 22,1 és 22,1-3', 'Zsolt 22,1.22,1-3'],
            'another psalm after a semicolon' => ['Zsolt 41,2,3;42,3.4', 'Zsolt 41,2.3;42,3.4'],
            'correct psalm' => ['Zsolt 123,2-5.7-8', 'Zsolt 123,2-5.7-8'],
            'other books may cross chapters' => ['1Jn 1,5-2,2', '1Jn 1,5-2,2'],
        ];
    }

    public function test_psalm_with_commas_keeps_all_its_verses_when_converted(): void
    {
        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);

        $this->assertEquals('Zsolt33,1-2.4-5.18-19', $service->convertRef($service->cleanRef('Zsolt 32,1-2.4-5,18-19')));
    }

    // -------------------------------------------------------------------------
    // Processed refs content
    // -------------------------------------------------------------------------

    public function test_service_skips_parts_without_ref(): void
    {
        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $result = $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        // 'evangélium előtti vers' has null ref and must not appear
        $this->assertNotNull($result);
        foreach ($result->processed_refs as $ref) {
            $this->assertNotEmpty($ref);
        }
    }

    // -------------------------------------------------------------------------
    // DailyReading model
    // -------------------------------------------------------------------------

    public function test_is_available_returns_true_for_fetched_status(): void
    {
        $reading = DailyReading::factory()->available()->make();

        $this->assertTrue($reading->isAvailable());
    }

    public function test_is_available_returns_true_for_commentaries_queued_status(): void
    {
        $reading = DailyReading::factory()->commentariesQueued()->make();

        $this->assertTrue($reading->isAvailable());
    }

    public function test_is_available_returns_false_for_failed_status(): void
    {
        $reading = DailyReading::factory()->failed()->make();

        $this->assertFalse($reading->isAvailable());
    }

    public function test_is_available_returns_false_when_no_processed_refs(): void
    {
        $reading = DailyReading::factory()->make([
            'status' => DailyReading::STATUS_FETCHED,
            'processed_refs' => null,
        ]);

        $this->assertFalse($reading->isAvailable());
    }

    public function test_get_combined_ref_string_joins_refs_with_semicolon(): void
    {
        $reading = DailyReading::factory()->make([
            'processed_refs' => ['Mik7,14-15', 'Lk15,1-3'],
        ]);

        $this->assertEquals('Mik7,14-15;Lk15,1-3', $reading->combinedRefString);
    }

    public function test_get_combined_ref_string_returns_empty_when_no_refs(): void
    {
        $reading = DailyReading::factory()->make(['processed_refs' => null]);

        $this->assertEquals('', $reading->combinedRefString);
    }

    // -------------------------------------------------------------------------
    // FetchDailyReadingJob
    // -------------------------------------------------------------------------

    public function test_fetch_job_dispatches_commentary_job_on_success(): void
    {
        Queue::fake();

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        $job = new FetchDailyReadingJob('2026-03-07');
        $job->handle(app(DailyReadingService::class));

        Queue::assertPushed(QueueDailyReadingCommentariesJob::class);
    }

    public function test_fetch_job_does_not_dispatch_commentary_job_on_failure(): void
    {
        Queue::fake();

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response(null, 503),
        ]);

        $job = new FetchDailyReadingJob('2026-03-07');
        $job->handle(app(DailyReadingService::class));

        Queue::assertNotPushed(QueueDailyReadingCommentariesJob::class);
    }

    // -------------------------------------------------------------------------
    // Nested parts / cause filtering
    // -------------------------------------------------------------------------

    public function test_service_flattens_nested_parts_and_uses_full_form(): void
    {
        $response = $this->sampleResponse;
        $response['celebration'][0]['parts'][] = [
            ['short_title' => 'evangélium', 'ref' => 'Jn 4,5-42'],
            ['cause' => 'rövidebb forma', 'short_title' => 'evangélium', 'ref' => 'Jn 4,5-15'],
        ];

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($response, 200),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $result = $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        $this->assertNotNull($result);
        // Only the full form ref (Jn 4,5-42) should appear, not the short form
        $combinedRefs = implode(' ', $result->processed_refs);
        $this->assertStringContainsString('Jn4,5-42', $combinedRefs);
        $this->assertStringNotContainsString('Jn4,5-15', $combinedRefs);
    }

    public function test_service_does_not_duplicate_reading_from_nested_variants(): void
    {
        $response = $this->sampleResponse;
        $response['celebration'][0]['parts'][] = [
            ['short_title' => 'evangélium', 'ref' => 'Jn 4,5-42'],
            ['cause' => 'rövidebb forma', 'short_title' => 'evangélium', 'ref' => 'Jn 4,5-15'],
        ];

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($response, 200),
        ]);

        /** @var DailyReadingService $service */
        $service = app(DailyReadingService::class);
        $result = $service->fetchAndStore(new \DateTimeImmutable('2026-03-07'));

        $this->assertNotNull($result);
        $this->assertCount(4, $result->processed_refs);
    }

    // -------------------------------------------------------------------------
    // Artisan command --recreate option
    // -------------------------------------------------------------------------

    public function test_command_recreate_option_deletes_existing_record_before_fetch(): void
    {
        DailyReading::factory()->create([
            'date' => '2026-03-07',
            'status' => DailyReading::STATUS_FETCHED,
            'celebration_name' => 'old name',
        ]);

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        $this->artisan('szentiras:fetch-daily-reading', [
            '--date' => '2026-03-07',
            '--sync' => true,
            '--recreate' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('daily_readings', 1);
        $this->assertDatabaseHas('daily_readings', [
            'date' => '2026-03-07',
            'celebration_name' => 'nagyböjti idő 2. hét, szombat',
        ]);
    }

    public function test_command_without_recreate_does_not_delete_existing_record(): void
    {
        DailyReading::factory()->create([
            'date' => '2026-03-07',
            'status' => DailyReading::STATUS_FETCHED,
        ]);

        Http::fake([
            'szentjozsefhackathon.github.io/*' => Http::response($this->sampleResponse, 200),
        ]);

        $this->artisan('szentiras:fetch-daily-reading', [
            '--date' => '2026-03-07',
            '--sync' => true,
        ])->assertSuccessful();

        // Record updated in place, still only one row
        $this->assertDatabaseCount('daily_readings', 1);
    }
}

