<?php

namespace SzentirasHu\Test\Hebrew;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Runs the script with fake `docker` and `claude` commands, so it reaches neither the database nor the model.
 */
class GenerateHebrewDictionaryScriptTest extends TestCase
{
    private const WORDS = [
        ['strong' => '1254a', 'language' => 'heb', 'lemma' => 'בָּרָא', 'transliteration' => 'bārāʾ', 'part_of_speech' => 'V', 'gloss' => 'shape', 'homographs' => 'H1254b (be fat)', 'occurrences' => [['GEN', 1, 1], ['GEN', 1, 21]]],
        ['strong' => '7225', 'language' => 'heb', 'lemma' => 'רֵאשִׁית', 'transliteration' => 'rēʾšît', 'part_of_speech' => 'N', 'gloss' => 'beginning', 'homographs' => 'nincs', 'occurrences' => [['GEN', 1, 1]]],
    ];

    private Filesystem $filesystem;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filesystem = new Filesystem;
        $this->directory = sys_get_temp_dir().'/hebrew-dictionary-'.bin2hex(random_bytes(8));
        $this->filesystem->mkdir($this->directory.'/bin');
        $this->filesystem->dumpFile($this->directory.'/words', implode("\n", array_map(json_encode(...), self::WORDS)));
        $this->filesystem->dumpFile($this->directory.'/books', json_encode(['usx' => 'GEN', 'abbrev' => 'Ter', 'translation' => 'SZIT']));
        $this->fakeCommand('docker', 'if grep -q hebrew_words; then cat "$FAKE_DIRECTORY/words"; else cat "$FAKE_DIRECTORY/books"; fi');
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->directory);
        parent::tearDown();
    }

    public function test_the_prompt_lists_where_the_word_occurs(): void
    {
        $process = $this->runScript('--dry-run', '--word', '1254a');

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertStringContainsString('Azonos alakú, de más szavak: H1254b (be fat)', $process->getOutput());
        self::assertStringContainsString('Előfordulás a héber szövegben: 2 vers: Ter 1,1; Ter 1,21', $process->getOutput());
        self::assertStringNotContainsString('H7225', $process->getOutput());
    }

    public function test_entries_are_saved_and_the_finished_words_are_skipped(): void
    {
        $this->fakeClaude([$this->entry('1254a', 'Ter 1,1'), $this->entry('H7225', 'Ter 1,1')]);

        $process = $this->runScript();

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $saved = json_decode((string) file_get_contents($this->directory.'/output/7225_claude-opus-5-6.json'), true);
        self::assertSame(['word', 'meanings', 'etymology', 'notes'], array_keys($saved));
        self::assertFileExists($this->directory.'/output/1254a_claude-opus-5-6.json');
        self::assertStringContainsString('0 szó vár generálásra.', $this->runScript()->getOutput());
    }

    public function test_a_word_missing_from_the_response_is_reported(): void
    {
        $this->fakeClaude([$this->entry('1254a', 'Ter 1,1')]);

        $process = $this->runScript();

        self::assertSame(1, $process->getExitCode());
        self::assertStringContainsString('kimaradt: 7225', $process->getOutput());
        self::assertFileDoesNotExist($this->directory.'/output/7225_claude-opus-5-6.json');
    }

    public function test_nothing_is_saved_when_the_model_fails(): void
    {
        $this->fakeCommand('claude', 'echo \'{"is_error": true, "result": "usage limit"}\'');

        $process = $this->runScript();

        self::assertSame(1, $process->getExitCode());
        self::assertStringContainsString('usage limit', $process->getErrorOutput());
        self::assertSame([], glob($this->directory.'/output/*'));
    }

    public function test_the_check_finds_the_cited_verses_without_the_word(): void
    {
        $this->fakeClaude([$this->entry('1254a', 'Ter 1,1.21'), $this->entry('7225', 'Ter 1,1; 2,3')]);
        $this->runScript();

        $process = $this->runScript('--check');

        self::assertSame(1, $process->getExitCode());
        self::assertStringContainsString('2 szócikk, 3 idézett versben szerepel a szó, 1 helyen nem található.', $process->getOutput());
        self::assertStringContainsString('H7225: GEN 2,3', $process->getOutput());
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(string $strong, string $citation): array
    {
        return ['strong' => $strong, 'word' => 'szó', 'meanings' => [['meaning' => 'jelentés', 'explanation' => "Például ({$citation})."]], 'etymology' => '', 'notes' => ''];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function fakeClaude(array $entries): void
    {
        $this->filesystem->dumpFile($this->directory.'/response', json_encode(['is_error' => false, 'structured_output' => ['entries' => $entries], 'usage' => ['output_tokens' => 42]]));
        $this->fakeCommand('claude', 'cat "$FAKE_DIRECTORY/response"');
    }

    private function fakeCommand(string $name, string $body): void
    {
        $this->filesystem->dumpFile($this->directory.'/bin/'.$name, "#!/usr/bin/env bash\n{$body}\n");
        $this->filesystem->chmod($this->directory.'/bin/'.$name, 0755);
    }

    private function runScript(string ...$arguments): Process
    {
        $projectDirectory = dirname(__DIR__, 3);
        $process = new Process(
            ['python3', $projectDirectory.'/scripts/generate-hebrew-dictionary.py', '--output', $this->directory.'/output', ...$arguments],
            $projectDirectory,
            ['PATH' => $this->directory.'/bin:'.getenv('PATH'), 'FAKE_DIRECTORY' => $this->directory, 'PYTHONIOENCODING' => 'utf-8'],
        );
        $process->run();

        return $process;
    }
}
