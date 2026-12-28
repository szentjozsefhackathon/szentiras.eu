<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;
use SzentirasHu\Service\Hebrew\HebrewVerseAnalysisService;

class ExportHebrewVerseAnalysisContext extends Command
{
    /**
     * @var string
     */
    protected $signature = 'szentiras:export-hebrew-verse-analysis-context
        {usxCode : The book, like GEN }
        {chapter}
        {--words=180 : The words of a part }
        {--translations=KNB,SZIT,RUF }
    ';

    /**
     * @var string
     */
    protected $description = 'Prints the input of the Hebrew verse analysis of a chapter as a JSON list.';

    public function handle(HebrewVerseAnalysisService $verseAnalysisService): int
    {
        $this->output->write(json_encode($verseAnalysisService->export(
            $this->argument('usxCode'),
            (int) $this->argument('chapter'),
            (int) $this->option('words'),
            explode(',', $this->option('translations')),
        ), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), false, OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
