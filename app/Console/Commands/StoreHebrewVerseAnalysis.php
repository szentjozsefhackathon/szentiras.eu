<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use JsonException;
use SzentirasHu\Service\Hebrew\HebrewVerseAnalysisService;
use UnexpectedValueException;

class StoreHebrewVerseAnalysis extends Command
{
    /**
     * @var string
     */
    protected $signature = 'szentiras:store-hebrew-verse-analysis
        {usxCode : The book, like GEN }
        {chapter}
        {file : The segments of the whole chapter as JSON, "-" for the standard input }
        {--created-by=claude }
    ';

    /**
     * @var string
     */
    protected $description = 'Checks the generated Hebrew verse analysis of a chapter and saves it.';

    public function handle(HebrewVerseAnalysisService $verseAnalysisService): int
    {
        $file = $this->argument('file');
        try {
            $semantic = json_decode((string) file_get_contents($file === '-' ? 'php://stdin' : $file), true, flags: JSON_THROW_ON_ERROR);
            $path = $verseAnalysisService->store(
                $this->argument('usxCode'), (int) $this->argument('chapter'), (array) $semantic, $this->option('created-by'),
            );
        } catch (JsonException|UnexpectedValueException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info("Saved: {$path}");

        return self::SUCCESS;
    }
}
