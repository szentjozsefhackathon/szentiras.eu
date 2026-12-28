<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Hebrew\HebrewNormalizer;
use SzentirasHu\Service\Hebrew\HebrewVerseAnalysisService;
use SzentirasHu\Test\Common\FastDatabaseTestCase;
use UnexpectedValueException;

class HebrewVerseAnalysisTest extends FastDatabaseTestCase
{
    private const SEGMENTS = [
        ['wordIndexes' => [0], 'meaning' => 'kezdetben'],
        ['wordIndexes' => [1, 2], 'meaning' => 'teremtette Isten', 'alternatives' => ['alkotta Isten']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['hebrew.enabled' => true, 'hebrew.versification.TESTTRANS' => []]);
        HebrewVerse::factory()->create(['chapter' => 2, 'verse' => 3]);
        HebrewVerse::factory()->create(['chapter' => 2, 'verse' => 4]);
    }

    private function store(array $segments = self::SEGMENTS): string
    {
        return app(HebrewVerseAnalysisService::class)->store('GEN', 2, ['verses' => [
            ['verse' => 3, 'segments' => $segments],
            ['verse' => 4, 'segments' => $segments],
        ]], 'test');
    }

    public function test_verses_get_a_button_that_loads_their_analysis(): void
    {
        $this->store();

        $this->get('/WLC/Ter2')
            ->assertOk()
            ->assertSee('data-url="'.route('hebrewVerseAnalysis.show', 'GEN_2_3').'"', false)
            ->assertSee('data-replaces="hebrew-verse-text-GEN_2_3"', false)
            ->assertSee('id="hebrew-verse-text-GEN_2_3"', false)
            ->assertDontSee('kezdetben');
        $this->get('/WLC/elemzes/GEN_2_3')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSeeInOrder(['data-i="0"', 'kezdetben', 'data-i="1"', 'data-i="2"', 'teremtette Isten', '(alkotta Isten)'], false);
    }

    public function test_verses_have_the_button_next_to_a_translation_too(): void
    {
        $this->store();

        $this->get('/WLC/Ter2?compare=TESTTRANS')
            ->assertOk()
            ->assertSee('compareGridHeader', false)
            ->assertSee('verse-analysis-toggle', false);
    }

    public function test_verses_without_analysis_have_no_button(): void
    {
        $this->get('/WLC/Ter2')->assertOk()->assertDontSee('verse-analysis-toggle', false);
        $this->get('/WLC/elemzes/GEN_2_3')->assertNotFound();
        $this->get('/WLC/elemzes/GEN_9_9')->assertNotFound();
    }

    public function test_analysis_of_a_changed_text_is_not_used(): void
    {
        $this->store();
        HebrewVerse::query()->where('verse', 4)->update(['words' => json_encode([['text' => 'אור', 'lemma' => '216', 'morph' => 'HNcbsa', 'after' => '']])]);

        $this->get('/WLC/Ter2')->assertOk()->assertDontSee('verse-analysis-toggle', false);
        $this->get('/WLC/elemzes/GEN_2_3')->assertNotFound();
    }

    public function test_segments_have_to_cover_every_word(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->store([['wordIndexes' => [0, 1], 'meaning' => 'kezdetben teremtette']]);
    }

    public function test_store_command_reports_invalid_input(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'analysis');
        file_put_contents($file, '{"verses": []}');

        $this->artisan('szentiras:store-hebrew-verse-analysis', ['usxCode' => 'GEN', 'chapter' => 2, 'file' => $file])->assertFailed();
        Storage::disk('local')->assertDirectoryEmpty('');
        unlink($file);
    }

    public function test_export_command_describes_the_words(): void
    {
        HebrewWord::factory()->create(['strong' => '7225', 'lemma' => 'רֵאשִׁית', 'gloss' => 'beginning']);

        Artisan::call('szentiras:export-hebrew-verse-analysis-context', [
            'usxCode' => 'GEN', 'chapter' => 2, '--words' => 3, '--translations' => 'TESTTRANS',
        ]);
        $parts = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertCount(2, $parts);
        $this->assertSame(['lemma' => 'רֵאשִׁית', 'meanings' => ['beginning']], $parts[0]['dictionary']['H7225']);
        $this->assertSame(['בְּ/רֵאשִׁית', 'H7225', 'HR/Ncfsa'], $parts[0]['verses'][0]['words'][0]);
        $this->assertNotEmpty($parts[0]['verses'][0]['translations']['TESTTRANS']);
        $this->assertStringContainsString('főnév', $parts[0]['morphology']['HR/Ncfsa']);
    }

    #[DataProvider('accentedTexts')]
    public function test_only_the_cantillation_marks_are_left_out(string $accented, string $plain): void
    {
        $this->assertSame($plain, HebrewNormalizer::withoutAccents($accented));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function accentedTexts(): array
    {
        return [
            'accent' => ["בְּרֵאשִׁ\u{0596}ית", 'בְּרֵאשִׁית'],
            'meteg' => ["הָ\u{05BD}אָ\u{0591}רֶץ", 'הָאָרֶץ'],
            'paseq' => [" \u{05C0}", ''],
            'maqqef and sof pasuq' => ["\u{05BE}\u{05C3}", "\u{05BE}\u{05C3}"],
        ];
    }
}
