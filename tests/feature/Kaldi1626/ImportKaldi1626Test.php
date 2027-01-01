<?php

namespace SzentirasHu\Test\Kaldi1626;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use SzentirasHu\Models\Kaldi1626Verse;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class ImportKaldi1626Test extends FastDatabaseTestCase
{
    private const ORIGINAL = "Mt\t1\t1\tA' IESUS Kriſtus , koͤnyve .\nMt\t1\t2\tAbrahám nem-@@zé Iſaákot .\nMt\t16\t39\tXVI . RÉsz .\nMan\t1\t1\tUram\n";

    private const NORMALIZED = "Mt\t1\t1\ta Jézus Krisztus , könyve .\nMt\t1\t2\tÁbrahám nemzé Izsákot .\nMt\t16\t39\tXVI . rész .\nMan\t1\t1\tUram\n";

    private function fakeCorpus(string $normalized = self::NORMALIZED): void
    {
        config(['kaldi1626.text_url' => 'https://example.com/corpus', 'kaldi1626.corrections' => []]);
        Http::preventStrayRequests();
        Http::fake([
            'example.com/corpus/Kaldi_b.tsv' => Http::response(self::ORIGINAL),
            'example.com/corpus/Kaldi_n.tsv' => Http::response($normalized),
        ]);
    }

    public function test_the_new_testament_is_imported_and_the_import_can_be_repeated(): void
    {
        $this->fakeCorpus();

        $this->artisan('szentiras:import-kaldi-1626')->assertSuccessful();
        $this->artisan('szentiras:import-kaldi-1626')->assertSuccessful();

        $this->assertSame(
            [["A' IESUS Kriſtus, koͤnyve.", 'A Jézus Krisztus, könyve.'], ['Abrahám nemzé Iſaákot.', 'Ábrahám nemzé Izsákot.']],
            Kaldi1626Verse::query()->orderBy('verse')->get()->map(fn (Kaldi1626Verse $verse): array => [$verse->original, $verse->normalized])->all(),
        );
    }

    public function test_the_words_of_the_configuration_are_corrected(): void
    {
        $this->fakeCorpus();
        config(['kaldi1626.corrections' => ['MAT_1_2' => ['nemzé', "nem\u{0304}zé"]]]);

        $this->artisan('szentiras:import-kaldi-1626')->assertSuccessful();

        $this->assertSame("Abrahám nem\u{0304}zé Iſaákot.", Kaldi1626Verse::query()->firstWhere('verse', 2)?->original);
    }

    public function test_a_correction_that_does_not_fit_stops_the_import(): void
    {
        $this->fakeCorpus();
        config(['kaldi1626.corrections' => ['MAT_1_2' => ['nincs', 'van']]]);

        $this->expectException(RuntimeException::class);

        $this->artisan('szentiras:import-kaldi-1626')->run();
    }

    public function test_the_old_text_is_kept_if_the_two_files_differ(): void
    {
        $this->fakeCorpus("Mt\t1\t1\ta Jézus Krisztus\n");
        Kaldi1626Verse::factory()->create();

        try {
            $this->artisan('szentiras:import-kaldi-1626')->run();
            $this->fail('The import must stop.');
        } catch (RuntimeException) {
            $this->assertSame(1, Kaldi1626Verse::query()->count());
        }
    }
}
