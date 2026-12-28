<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Test\Common\TestCase;

/**
 * The meanings and the other readings of a segment have to come from the Hungarian translations, not from the dictionary.
 */
class GenerateHebrewVerseAnalysisScriptTest extends TestCase
{
    private const TRANSLATIONS = [
        'SZIT' => 'Isten lelke lebegett a vizek fölött.',
        'RUF' => 'csendes vizekhez vezet engem.',
    ];

    #[DataProvider('alternatives')]
    public function test_only_readings_of_the_translations_are_kept(string $text, string $translation, bool $isKept): void
    {
        $alternative = ['text' => $text, 'translation' => $translation];

        $this->assertSame($isKept, $this->runFunction('is_supported', $alternative, self::TRANSLATIONS));
    }

    public function test_the_meaning_has_the_very_words_of_the_first_translation_that_has_the_verse(): void
    {
        $verses = [['verse' => 2, 'segments' => [
            ['wordIndexes' => [0], 'meaning' => 'és Isten lelke'],
            ['wordIndexes' => [1], 'meaning' => 'Isten szele'],
            ['wordIndexes' => [2], 'meaning' => 'vizek fölé'],
            ['wordIndexes' => [3], 'meaning' => 'vezet engem'],
            ['wordIndexes' => [4], 'meaning' => 'vezet engem', 'translation' => 'RUF'],
        ]]];

        $lines = $this->runFunction('unsupported_meanings', ['verses' => [['translations' => self::TRANSLATIONS]]], $verses);

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('(szele)', $lines[0]);
        $this->assertStringContainsString('(fölé)', $lines[1]);
        $this->assertStringContainsString('(vezet, engem)', $lines[2]);
    }

    /**
     * The result of a function of the script.
     *
     * @param  array<mixed>  ...$arguments
     */
    private function runFunction(string $function, array ...$arguments): mixed
    {
        $code = <<<'PYTHON'
            import importlib.util, json, sys
            sys.dont_write_bytecode = True
            spec = importlib.util.spec_from_file_location("script", sys.argv[1])
            script = importlib.util.module_from_spec(spec)
            spec.loader.exec_module(script)
            print(json.dumps(getattr(script, sys.argv[2])(*map(json.loads, sys.argv[3:]))))
            PYTHON;

        $result = Process::run([
            'python3', '-c', $code, base_path('scripts/generate-hebrew-verse-analysis.py'),
            $function, ...array_map(json_encode(...), $arguments),
        ])->throw();

        return json_decode($result->output(), true);
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function alternatives(): array
    {
        return [
            'words of the translation' => ['csendes vizekhez', 'RUF', true],
            'with the conjunction of the Hebrew text' => ['és csendes vizekhez', 'RUF', true],
            'another inflection' => ['csendes vizeknél', 'RUF', false],
            'words that stand apart' => ['csendes engem', 'RUF', false],
            'invented' => ['Isten szele', 'SZIT', false],
            'words of another translation' => ['csendes vizekhez', 'SZIT', false],
        ];
    }
}
