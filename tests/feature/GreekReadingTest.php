<?php

namespace SzentirasHu\Test;

use Normalizer;
use SzentirasHu\Service\Greek\GreekReadingCourse;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class GreekReadingTest extends FastDatabaseTestCase
{
    /**
     * @return list<string>
     */
    private function lettersOf(string $text): array
    {
        $decomposed = mb_strtolower(Normalizer::normalize($text, Normalizer::FORM_D));
        preg_match_all('/[α-ω]/u', str_replace('ς', 'σ', $decomposed), $matches);

        return array_values(array_unique($matches[0]));
    }

    /**
     * @param  list<array{sign: string, name: string, sound: string}>  $letters
     * @return list<string>
     */
    private function signsOf(array $letters): array
    {
        return $this->lettersOf(implode(' ', array_column($letters, 'sign')));
    }

    /**
     * @return list<string>
     */
    private function formsOfThePassage(): array
    {
        return array_column(array_merge(...array_merge(...(new GreekReadingCourse())->verses())), 'form');
    }

    public function test_the_lesson_shows_the_passage_and_stays_out_of_the_search_engines(): void
    {
        $this->get('/gorog-olvasas')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('<h1 class="h2">Görög olvasólecke</h1>', false)
            ->assertSee('data-form="arche"', false)
            ->assertSee('Οὗτος ἦν ἐν ἀρχῇ πρὸς τὸν Θεόν.')
            ->assertSee('hútosz én en arkhé prosz ton theon')
            ->assertSee('Ὁ Θεὸς ἀγάπη ἐστίν');
    }

    public function test_every_phrase_uses_only_the_letters_already_learned(): void
    {
        $course = new GreekReadingCourse();
        $learned = [];

        foreach ($course->steps() as $step) {
            $learned = array_merge($learned, $this->signsOf($step['letters']));
            $this->assertSame([], array_diff($this->lettersOf($step['phrase']['text']), $learned), $step['title']);
        }

        $learned = array_merge($learned, $this->signsOf($course->aloneStep()['letters']));
        $this->assertSame([], array_diff($this->lettersOf($course->aloneStep()['phrase']['text']), $learned));
        foreach ($course->gifts() as $gift) {
            $this->assertSame([], array_diff($this->lettersOf($gift['text']), $learned), $gift['text']);
        }
        $this->assertCount(16, $learned);
        $this->assertSame($learned, array_unique($learned));
    }

    public function test_every_letter_has_its_own_answer_in_the_quiz(): void
    {
        $course = new GreekReadingCourse();
        $letters = array_merge(array_merge(...array_column($course->steps(), 'letters')), $course->aloneStep()['letters']);
        $sounds = array_column($letters, 'sound');

        $this->assertSame($sounds, array_unique($sounds));
    }

    public function test_every_word_of_the_passage_is_taught_once_and_can_be_found(): void
    {
        $course = new GreekReadingCourse();
        $forms = $this->formsOfThePassage();
        $taught = array_merge(array_merge(...array_column($course->steps(), 'words')), [$course->aloneStep()['word']]);

        $this->assertEqualsCanonicalizing(array_keys($course->words()), $taught);
        $this->assertEqualsCanonicalizing(array_keys($course->words()), array_unique($forms));
        foreach ($course->steps() as $step) {
            $this->assertSame([], array_diff($step['hunt'], $forms), $step['title']);
        }
    }

    public function test_the_tasks_state_the_right_number_of_words(): void
    {
        $counts = array_count_values($this->formsOfThePassage());

        $this->assertSame(3, $counts['logos']);
        $this->assertSame(3, $counts['ho']);
        $this->assertSame(4, $counts['was']);
        $this->assertSame(2, $counts['kai']);
        $this->assertSame(3, $counts['theos'] + $counts['theon']);
        $this->assertSame(6, $counts['pros'] + $counts['ton'] + $counts['theon']);
        $this->assertSame(2, $counts['arche']);
    }
}
