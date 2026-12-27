<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Ai\AiPromptService;
use SzentirasHu\Test\Common\TestCase;

class GenerateHebrewWordTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private const ENTRY = [
        'word' => 'בָּרָא',
        'meanings' => [
            ['meaning' => 'teremt', 'explanation' => 'Qal igetörzsben.'],
            ['meaning' => 'létrehoz', 'explanation' => ''],
        ],
        'etymology' => 'Eredete bizonytalan.',
        'notes' => 'Alanya mindig Isten.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['ai.configurations.hebrew_word_translation.model' => 'test-model']);
    }

    private function mockAi(string $response): MockInterface
    {
        $mock = Mockery::mock(AiPromptService::class);
        $mock->shouldReceive('extractTextAndTokens')->andReturn([$response, 42]);
        $this->app->instance(AiPromptService::class, $mock);

        return $mock;
    }

    public function test_the_prompt_tells_apart_the_words_spelled_the_same(): void
    {
        HebrewWord::factory()->create(['strong' => '1254a', 'lemma' => 'בָּרָא', 'transliteration' => 'bārāʾ', 'part_of_speech' => 'V', 'gloss' => 'shape']);
        HebrewWord::factory()->create(['strong' => '1254b', 'lemma' => 'בָּרָא', 'gloss' => 'be fat']);
        $this->mockAi(json_encode(self::ENTRY))
            ->shouldReceive('generate')
            ->once()
            ->with('hebrew_word_translation', false, [
                'strong_number' => '1254a',
                'language' => 'bibliai héber',
                'hebrew_word' => 'בָּרָא',
                'transliteration' => 'bārāʾ',
                'part_of_speech' => 'V',
                'gloss' => 'shape',
                'homographs' => 'H1254b (be fat)',
            ], null, ['model' => 'test-model'])
            ->andReturn('response');

        $this->artisan('szentiras:generate-hebrew-word-translations', ['--word' => '1254a'])->assertSuccessful();

        $this->assertSame(self::ENTRY, json_decode(Storage::disk('local')->get('translation/hebrew/1254a_test-model.json'), true));
    }

    public function test_every_placeholder_of_the_prompt_is_filled(): void
    {
        $prompt = file_get_contents(config('ai.configurations.hebrew_word_translation.user_prompt'));
        preg_match_all('/\{(\w+)\}/', $prompt, $matches);

        $this->assertEqualsCanonicalizing(
            ['strong_number', 'language', 'hebrew_word', 'transliteration', 'part_of_speech', 'gloss', 'homographs'],
            $matches[1],
        );
    }

    public function test_the_most_frequent_words_are_generated_first_up_to_the_limit(): void
    {
        HebrewWord::factory()->create(['strong' => '1', 'verse_count' => 5]);
        HebrewWord::factory()->create(['strong' => '2', 'verse_count' => 500]);
        HebrewWord::factory()->create(['strong' => '3', 'verse_count' => 50]);
        HebrewWord::factory()->create(['strong' => '4', 'verse_count' => 0]);
        $this->mockAi(json_encode(self::ENTRY))->shouldReceive('generate')->times(3)->andReturn('response');

        $this->artisan('szentiras:generate-hebrew-word-translations', ['--limit' => 2])->assertSuccessful();
        $this->assertEqualsCanonicalizing(
            ['translation/hebrew/2_test-model.json', 'translation/hebrew/3_test-model.json'],
            Storage::disk('local')->allFiles(),
        );

        $this->artisan('szentiras:generate-hebrew-word-translations')->assertSuccessful();
        Storage::disk('local')->assertExists('translation/hebrew/1_test-model.json');
        Storage::disk('local')->assertMissing('translation/hebrew/4_test-model.json');
    }

    public function test_a_failed_word_does_not_stop_the_others(): void
    {
        HebrewWord::factory()->create(['strong' => '1', 'verse_count' => 5]);
        HebrewWord::factory()->create(['strong' => '2', 'verse_count' => 1]);
        $mock = $this->mockAi(json_encode(self::ENTRY));
        $mock->shouldReceive('generate')->once()->andThrow(new RuntimeException('timeout'));
        $mock->shouldReceive('generate')->once()->andReturn('response');

        $this->artisan('szentiras:generate-hebrew-word-translations')
            ->expectsOutputToContain('H1: timeout')
            ->assertFailed();

        $this->assertSame(['translation/hebrew/2_test-model.json'], Storage::disk('local')->allFiles());
    }

    public function test_a_bad_response_is_not_saved(): void
    {
        HebrewWord::factory()->create();
        $this->mockAi('not json')->shouldReceive('generate')->andReturn('response');

        $this->artisan('szentiras:generate-hebrew-word-translations')
            ->expectsOutputToContain('Bad response from AI: not json')
            ->assertFailed();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_generated_entries_are_loaded_in_place_of_the_earlier_ones(): void
    {
        $word = HebrewWord::factory()->create(['strong' => '1254a']);
        $word->meanings()->create(['order' => 0, 'meaning' => 'régi', 'explanation' => '']);
        $notGenerated = HebrewWord::factory()->create(['strong' => '7225']);
        Storage::disk('local')->put('translation/hebrew/1254a_test-model.json', json_encode(self::ENTRY));

        $this->artisan('szentiras:generate-hebrew-word-translations', ['--source' => 'filesystem'])
            ->expectsOutputToContain('Loaded 1 word(s), 1 have no generated entry yet.')
            ->assertSuccessful();

        $word->refresh();
        $this->assertSame('test-model', $word->source);
        $this->assertSame('Alanya mindig Isten.', $word->notes);
        $this->assertSame(['teremt', 'létrehoz'], $word->meanings->pluck('meaning')->all());
        $this->assertCount(0, $notGenerated->meanings);
    }

    public function test_words_without_an_entry_are_skipped_when_loading_from_s3(): void
    {
        Storage::fake('s3', ['throw' => true]);
        HebrewWord::factory()->create(['strong' => '7225', 'verse_count' => 50]);
        $word = HebrewWord::factory()->create(['strong' => '1254a', 'verse_count' => 5]);
        Storage::disk('s3')->put('translation/hebrew/1254a_test-model.json', json_encode(self::ENTRY));

        $this->artisan('szentiras:generate-hebrew-word-translations', ['--source' => 's3'])
            ->expectsOutputToContain('Loaded 1 word(s), 1 have no generated entry yet.')
            ->assertSuccessful();

        $this->assertSame('test-model', $word->refresh()->source);
    }

    public function test_an_unknown_source_is_refused(): void
    {
        $this->artisan('szentiras:generate-hebrew-word-translations', ['--source' => 'ftp'])->assertFailed();
    }
}
