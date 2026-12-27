<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Ai\HebrewWordTranslationService;
use Throwable;

class GenerateHebrewWordTranslations extends Command
{
    private const DIRECTORY = 'translation/hebrew';

    /**
     * @var string
     */
    protected $signature = 'szentiras:generate-hebrew-word-translations
        {--source= : s3 or filesystem. If given, nothing is generated, but the files generated earlier are loaded to the database }
        {--word= : Comma-separated extended Strong numbers, like 1254a,7225. If given, only these words are handled }
        {--limit= : Generate at most this many new words in this run, then stop }
        {--model= : The model to use. Defaults to the one in config/ai.php }
    ';

    /**
     * @var string
     */
    protected $description = 'Generates the Hungarian entries of the Hebrew words into the local storage, the most frequent words first. Words generated earlier are skipped.';

    public function handle(HebrewWordTranslationService $translationService): int
    {
        $source = $this->option('source');
        if ($source !== null && ! in_array($source, ['s3', 'filesystem'], true)) {
            $this->error("Unknown source '{$source}'. Use 's3' or 'filesystem'.");

            return self::FAILURE;
        }

        $model = $this->option('model') ?: config('ai.configurations.hebrew_word_translation.model');
        $hebrewWords = HebrewWord::query()
            ->when(
                $this->option('word'),
                fn ($query, string $words) => $query->whereIn('strong', array_map('trim', explode(',', $words))),
                fn ($query) => $query->where('verse_count', '>', 0),
            )
            ->orderByDesc('verse_count')
            ->orderBy('id')
            ->get();

        return $source === null
            ? $this->generate($hebrewWords, $translationService, $model)
            : $this->load($hebrewWords, $translationService, $model, $source === 's3' ? 's3' : 'local');
    }

    /**
     * @param  iterable<HebrewWord>  $hebrewWords
     */
    private function generate(iterable $hebrewWords, HebrewWordTranslationService $translationService, string $model): int
    {
        $limit = $this->option('limit') === null ? PHP_INT_MAX : (int) $this->option('limit');
        $attempted = 0;
        $failed = 0;
        $totalTokens = 0;

        foreach ($hebrewWords as $hebrewWord) {
            $path = $this->path($hebrewWord, $model);
            if (Storage::disk('local')->exists($path)) {
                continue;
            }
            if ($attempted >= $limit) {
                $this->info("Limit of {$limit} reached. Re-run to generate the next batch.");
                break;
            }

            $attempted++;
            try {
                $result = $translationService->generate($hebrewWord, ['model' => $model]);
            } catch (Throwable $exception) {
                $failed++;
                $this->error("H{$hebrewWord->strong}: {$exception->getMessage()}");

                continue;
            }
            $totalTokens += $result['tokenUsage'];
            Storage::disk('local')->put($path, json_encode($result['translation'], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->line("H{$hebrewWord->strong} {$hebrewWord->transliteration}: saved.");
        }

        $this->info('Generated '.($attempted - $failed)." word(s) with {$model}, {$failed} failed, {$totalTokens} tokens used.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The files are listed first, because reading a missing one from S3 throws an exception.
     *
     * @param  iterable<HebrewWord>  $hebrewWords
     */
    private function load(iterable $hebrewWords, HebrewWordTranslationService $translationService, string $model, string $disk): int
    {
        $generatedPaths = array_flip(Storage::disk($disk)->files(self::DIRECTORY));
        $loaded = 0;
        $missing = 0;

        foreach ($hebrewWords as $hebrewWord) {
            $path = $this->path($hebrewWord, $model);
            $translation = isset($generatedPaths[$path]) ? json_decode((string) Storage::disk($disk)->get($path), true) : null;
            if (! is_array($translation)) {
                $missing++;

                continue;
            }
            $translationService->persist($hebrewWord, $translation, $model);
            $loaded++;
        }

        $this->info("Loaded {$loaded} word(s), {$missing} have no generated entry yet.");

        return self::SUCCESS;
    }

    private function path(HebrewWord $hebrewWord, string $model): string
    {
        return self::DIRECTORY."/{$hebrewWord->strong}_{$model}.json";
    }
}
