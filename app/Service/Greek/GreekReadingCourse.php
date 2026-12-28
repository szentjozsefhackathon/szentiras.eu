<?php

namespace SzentirasHu\Service\Greek;

use SzentirasHu\Service\Greek\Lessons\Lesson01;
use SzentirasHu\Service\Greek\Lessons\Lesson02;

/**
 * The lessons of the Greek course. Every lesson is built on a passage: the reader learns the letters and
 * the words from the passage itself, and every phrase uses only what has already been met.
 *
 * The readings follow the Erasmian pronunciation usual in Hungary, in Hungarian spelling. They are also
 * what the speech synthesis of the browser reads out until there is a recording.
 *
 * @phpstan-type Word array{text: string, reading: string, meaning: string}
 * @phpstan-type Phrase array{text: string, reading: string, meaning: string, source?: string}
 * @phpstan-type Letter array{sign: string, name: string, sound: string}
 * @phpstan-type Token array{form: string, text: string}
 * @phpstan-type Step array{title: string, task: string, hunt: list<string>, count: int, words: list<string>, notes: list<string>, letters: list<Letter>, phrase: Phrase|null}
 * @phpstan-type Notice array{examples: list<string>, question: string, answer: list<string>}
 * @phpstan-type Alone array{task: string, words: list<string>, letters: list<Letter>, phrase: Phrase}
 * @phpstan-type Question array{question: string, accept: list<string>, phrase: Phrase}
 * @phpstan-type Lesson array{title: string, reference: string, intro: string, teaser: string, recall: Phrase|null, listen: string, words: array<string, Word>, verses: array<int, list<list<Token>>>, steps: list<Step>, notice: Notice, alone: Alone, questions: list<Question>, gifts: list<Phrase>}
 */
class GreekReadingCourse
{
    /** @var array<int, class-string<Lesson01|Lesson02>> */
    private const LESSONS = [
        1 => Lesson01::class,
        2 => Lesson02::class,
    ];

    /**
     * @return list<int>
     */
    public function numbers(): array
    {
        return array_keys(self::LESSONS);
    }

    /**
     * @return Lesson|null
     */
    public function lesson(int $number): ?array
    {
        $class = self::LESSONS[$number] ?? null;

        return $class === null ? null : (new $class())->content();
    }

    /**
     * The letters taught up to the end of the given lesson.
     *
     * @return list<Letter>
     */
    public function lettersUpTo(int $number): array
    {
        $letters = [];
        foreach ($this->numbers() as $lessonNumber) {
            $lesson = $this->lesson($lessonNumber);
            if ($lessonNumber <= $number && $lesson !== null) {
                $letters = array_merge($letters, ...array_column($lesson['steps'], 'letters'), ...[$lesson['alone']['letters']]);
            }
        }

        return $letters;
    }

    /**
     * The words taught up to the end of the given lesson.
     *
     * @return array<string, Word>
     */
    public function wordsUpTo(int $number): array
    {
        $words = [];
        foreach ($this->numbers() as $lessonNumber) {
            $lesson = $this->lesson($lessonNumber);
            if ($lessonNumber <= $number && $lesson !== null) {
                $words += $lesson['words'];
            }
        }

        return $words;
    }
}
