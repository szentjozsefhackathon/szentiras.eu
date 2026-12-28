<?php

namespace SzentirasHu\Test;

use Normalizer;
use PHPUnit\Framework\Attributes\DataProvider;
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
     * @return iterable<string, array{int}>
     */
    public static function lessonNumbers(): iterable
    {
        foreach ((new GreekReadingCourse())->numbers() as $number) {
            yield "lesson {$number}" => [$number];
        }
    }

    /**
     * @return list<string>
     */
    private function formsOfThePassage(int $number): array
    {
        return array_column(array_merge(...array_merge(...array_values((new GreekReadingCourse())->lesson($number)['verses']))), 'form');
    }

    public function test_the_first_lesson_shows_the_passage_and_stays_out_of_the_search_engines(): void
    {
        $this->get('/gorog-olvasas')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('<h1 class="h2">Kezdetben volt az Ige</h1>', false)
            ->assertSee('data-form="arche"', false)
            ->assertSee('Οὗτος ἦν ἐν ἀρχῇ πρὸς τὸν Θεόν.')
            ->assertSee('hútosz én en arkhé prosz ton theon')
            ->assertSee('Θεὸ<mark>ς</mark> ἦν', false)
            ->assertSee('Következő: 2. alkalom')
            ->assertDontSee('Emlékszel?');
    }

    public function test_the_second_lesson_starts_with_the_text_of_the_first(): void
    {
        $this->get('/gorog-olvasas/2')
            ->assertOk()
            ->assertSee('1. Emlékszel?')
            ->assertSee('Előző: 1. alkalom')
            ->assertSee('Hol világít a világosság?')
            ->assertSee('data-form="skotia_dat"', false);
    }

    public function test_a_missing_lesson_is_not_found(): void
    {
        $this->get('/gorog-olvasas/99')->assertNotFound();
        $this->get('/gorog-olvasas/0')->assertNotFound();
    }

    #[DataProvider('lessonNumbers')]
    public function test_every_phrase_uses_only_the_letters_already_learned(int $number): void
    {
        $course = new GreekReadingCourse();
        $lesson = $course->lesson($number);
        $learned = $this->signsOf($course->lettersUpTo($number - 1));

        foreach ($lesson['steps'] as $step) {
            $learned = array_merge($learned, $this->signsOf($step['letters']));
            $texts = implode(' ', [$step['phrase']['text'] ?? '', ...array_map(fn (string $form): string => $lesson['words'][$form]['text'], $step['words'])]);
            $this->assertSame([], array_diff($this->lettersOf($texts), $learned), $step['title']);
        }

        $learned = array_merge($learned, $this->signsOf($lesson['alone']['letters']));
        $this->assertSame([], array_diff($this->lettersOf($lesson['alone']['phrase']['text']), $learned));
        foreach ([...$lesson['gifts'], ...array_column($lesson['questions'], 'phrase')] as $gift) {
            $this->assertSame([], array_diff($this->lettersOf($gift['text']), $learned), $gift['text']);
        }
        $this->assertSame($learned, array_unique($learned));
    }

    #[DataProvider('lessonNumbers')]
    public function test_every_letter_has_its_own_answer_in_the_quiz(int $number): void
    {
        $sounds = array_column((new GreekReadingCourse())->lettersUpTo($number), 'sound');

        $this->assertSame($sounds, array_unique($sounds));
    }

    #[DataProvider('lessonNumbers')]
    public function test_every_word_of_the_passage_is_taught_once(int $number): void
    {
        $lesson = (new GreekReadingCourse())->lesson($number);
        $taught = array_merge(array_merge(...array_column($lesson['steps'], 'words')), $lesson['alone']['words']);

        $this->assertEqualsCanonicalizing(array_keys($lesson['words']), $taught);
        $this->assertEqualsCanonicalizing(array_keys($lesson['words']), array_unique($this->formsOfThePassage($number)));
    }

    #[DataProvider('lessonNumbers')]
    public function test_the_hunts_find_as_many_words_as_the_tasks_state(int $number): void
    {
        $forms = $this->formsOfThePassage($number);

        foreach ((new GreekReadingCourse())->lesson($number)['steps'] as $step) {
            $this->assertCount($step['count'], array_intersect($forms, $step['hunt']), $step['title']);
        }
    }

    #[DataProvider('lessonNumbers')]
    public function test_every_question_can_be_answered_from_the_passage(int $number): void
    {
        $forms = $this->formsOfThePassage($number);
        $questions = (new GreekReadingCourse())->lesson($number)['questions'];

        $this->assertNotEmpty($questions);
        foreach ($questions as $question) {
            $this->assertNotEmpty($question['accept']);
            $this->assertSame([], array_diff($question['accept'], $forms), $question['question']);
        }
    }
}
