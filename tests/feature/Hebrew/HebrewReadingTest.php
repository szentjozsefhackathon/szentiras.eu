<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Support\Facades\Cache;
use Normalizer;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Service\Hebrew\HebrewReadingCourse;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class HebrewReadingTest extends FastDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['hebrew.enabled' => true]);
    }

    public function test_the_lesson_is_missing_until_the_text_is_imported(): void
    {
        $this->get('/heber-olvasas')->assertNotFound();
    }

    public function test_the_lesson_shows_the_words_with_their_reading_and_leads_to_the_text(): void
    {
        HebrewVerse::factory()->create(['chapter' => 1, 'verse' => 1]);

        $this->get(route('hebrewReading.index'))
            ->assertOk()
            ->assertSee('<h1 class="h2">Héber betűk és olvasás kezdőknek</h1>', false)
            ->assertSee('שָׁלוֹם')
            ->assertSee('<strong>sálóm</strong>', false)
            ->assertSee('<strong>berésit</strong>', false)
            ->assertSee('data-sign="א" data-answer="alef (néma)"', false)
            ->assertSee('<link rel="canonical" href="'.route('hebrewReading.index').'" />', false)
            ->assertSee('href="'.route('hebrewText.show', 'Ter1').'"', false)
            ->assertSee('Open Scriptures Hebrew Bible')
            ->assertDontSee('<meta name="robots" content="noindex">', false);
    }

    public function test_the_lesson_is_not_indexed_while_the_hebrew_pages_are_switched_off(): void
    {
        config(['hebrew.enabled' => false]);
        HebrewVerse::factory()->create();

        $this->get('/heber-olvasas')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_the_landing_page_links_to_the_lesson(): void
    {
        HebrewVerse::factory()->create();

        $this->get('/WLC')->assertOk()->assertSee(route('hebrewReading.index'));
    }

    public function test_the_signs_and_words_of_the_lesson_are_styled(): void
    {
        $styles = (string) file_get_contents(resource_path('assets/less/app.less'));

        foreach (['Signs', 'Words', 'Sign', 'Word', 'Vowel', 'Final', 'Question', 'Similar'] as $part) {
            $this->assertMatchesRegularExpression("/^\\.hebrewReading{$part}\b/m", $styles);
        }
    }

    public function test_the_words_use_only_letters_and_vowels_already_taught(): void
    {
        $taught = '';
        $letters = [];
        foreach ((new HebrewReadingCourse)->steps() as $step) {
            foreach ($step['letters'] as $letter) {
                $letters[] = $letter['sign'];
                $taught .= $letter['sign'].($letter['final'] ?? '');
            }
            $taught .= implode('', array_column($step['vowels'], 'sign'));
            foreach ($step['words'] as $word) {
                $this->assertSame([], $this->unknownSigns($word['text'], $taught), "{$step['title']}: {$word['reading']}");
            }
        }

        $this->assertCount(22, array_unique($letters));
        foreach ((new HebrewReadingCourse)->firstVerse() as $word) {
            $this->assertSame([], $this->unknownSigns($word['text'], $taught), $word['reading']);
        }
    }

    /**
     * The dagesh, the dots of the shin and the mute sheva of the final kaf are explained in the notes.
     *
     * @return list<string>
     */
    private function unknownSigns(string $text, string $taught): array
    {
        $signs = static fn (string $value): array => mb_str_split((string) Normalizer::normalize($value, Normalizer::FORM_D));
        $text = str_replace('ךְ', 'ך', (string) Normalizer::normalize($text, Normalizer::FORM_D));

        return array_values(array_diff($signs($text), $signs($taught), ["\u{05BC}", "\u{05C1}", "\u{05C2}"]));
    }
}
