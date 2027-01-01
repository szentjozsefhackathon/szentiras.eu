<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Service\Kaldi1626\Kaldi1626TextParser;

class ImportKaldi1626 extends Command
{
    private const CHUNK_SIZE = 50;

    /**
     * @var string
     */
    protected $signature = 'szentiras:import-kaldi-1626';

    /**
     * @var string
     */
    protected $description = 'Imports the New Testament of the Káldi Bible of 1626 from the Parallel Bible Corpus. It can be repeated.';

    public function handle(Kaldi1626TextParser $parser): int
    {
        $originals = $this->download('Kaldi_b.tsv');
        $normalized = $this->download('Kaldi_n.tsv');
        if (array_keys($originals) !== array_keys($normalized)) {
            throw new RuntimeException('The two files of the corpus do not have the same verses.');
        }

        $corrections = config('kaldi1626.corrections');
        $rows = [];
        foreach ($parser->parseOriginal($originals) as $key => $original) {
            [$usxCode, $chapter, $verse] = explode('_', $key);
            if (isset($corrections[$key])) {
                $original = str_replace($corrections[$key][0], $corrections[$key][1], $original, $count);
                if ($count !== 1) {
                    throw new RuntimeException("The word to correct is not in {$key} exactly once.");
                }
            }
            $rows[] = [
                'usx_code' => $usxCode,
                'chapter' => (int) $chapter,
                'verse' => (int) $verse,
                'original' => $original,
                'normalized' => $parser->parseNormalized($normalized[$key], $original),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(static function () use ($rows): void {
            Kaldi1626Verse::query()->delete();
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                Kaldi1626Verse::query()->insert($chunk);
            }
        });
        $this->info(count($rows).' verses are imported.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, string> The marked up verses, keyed like MAT_1_1
     */
    private function download(string $file): array
    {
        $content = Http::timeout(60)->retry(3, 1000)->get(config('kaldi1626.text_url')."/{$file}")->throw()->body();

        $verses = [];
        foreach (explode("\n", trim($content)) as $line) {
            [$book, $chapter, $verse, $text] = explode("\t", rtrim($line, "\r")) + [null, null, null, null];
            if ($text === null) {
                throw new RuntimeException("Unexpected line in {$file}: {$line}");
            }
            $usxCode = config('kaldi1626.books')[$book] ?? null;
            $key = "{$usxCode}_{$chapter}_{$verse}";
            if ($usxCode !== null && ! in_array($key, config('kaldi1626.skipped_verses'), true)) {
                $verses[$key] = $text;
            }
        }
        if ($verses === []) {
            throw new RuntimeException("There are no verses in {$file}.");
        }

        return $verses;
    }
}
