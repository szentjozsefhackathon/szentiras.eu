<?php

namespace SzentirasHu\Test;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Models\MarginNote;
use SzentirasHu\Models\Picture;
use SzentirasHu\Service\MarginNote\MarginNoteService;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

/**
 * The seeded test text is TESTTRANS "Ter 2,3-4": "verse 100100200300" and "verse 100100200400".
 */
class MarginNotesTest extends FastDatabaseTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->directory = storage_path('framework/testing/margin-notes-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($image);
        Storage::disk('local')->put('pericope-pictures/kep.jpg', (string) ob_get_clean());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_pictures_and_quotations_stand_beside_the_text_with_their_phrases_linked(): void
    {
        $this->writeChapter($this->notes());

        $this->import()->assertSuccessful();

        [$fact, $quotation, $catechism] = MarginNote::query()->orderBy('position')->get()->all();
        $picture = Picture::query()->where('slug', 'edenkert')->firstOrFail();
        $this->get('/TESTTRANS/Ter2')
            ->assertOk()
            ->assertSee('passage-with-notes', false)
            ->assertSee('verse 100<a class="margin-note-link" href="#szeljegyzet-0-'.$fact->id.'">100200300</a>', false)
            ->assertSee('id="szeljegyzet-0-'.$fact->id.'" data-side="left" data-priority="1"', false)
            ->assertSee('style="--picture-ratio: '.round($picture->width / $picture->height, 3).'"', false)
            ->assertSee($picture->url('small'), false)
            ->assertSee('Régi Mester: Az Édenkert, 1500')
            ->assertSee('Forrás: Forrásmű')
            ->assertSee('id="szeljegyzet-0-'.$quotation->id.'" data-side="right" data-priority="2"', false)
            ->assertSee('„verse 100105000900”')
            ->assertSee('<a href="/TESTTRANS/Ter50,9">Ter 50,9</a>', false)
            ->assertSee('id="szeljegyzet-0-'.$catechism->id.'"', false)
            ->assertSee('„Pontos idézet.”')
            ->assertSee('A Katolikus Egyház Katekizmusa, 539')
            ->assertSee('margin-note-dialog', false);
    }

    public function test_only_the_notes_of_the_displayed_verses_are_shown(): void
    {
        $this->writeChapter($this->notes());
        $this->import()->assertSuccessful();

        $this->get('/TESTTRANS/Ter2,4')
            ->assertOk()
            ->assertSee('Párhuzam')
            ->assertDontSee('A szám');
        $this->get('/TESTTRANS/Ter50,9')
            ->assertOk()
            ->assertDontSee('margin-note', false);
    }

    public function test_every_passage_of_a_page_has_its_own_notes(): void
    {
        $this->writeChapter($this->notes());
        $this->import()->assertSuccessful();
        $note = MarginNote::query()->where('title', 'A szám')->firstOrFail();

        $content = (string) $this->get('/TESTTRANS/Ter50,9;Ter2,3')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'class="passage passage-with-notes"'));
        $this->assertSame(1, substr_count($content, 'id="szeljegyzet-1-'.$note->id.'"'));
    }

    public function test_a_note_belongs_to_its_verse_when_the_phrase_is_not_in_the_translation(): void
    {
        MarginNote::query()->create([
            'usx_code' => 'GEN', 'chapter' => 2, 'verse' => 3, 'phrase' => 'más fordítás', 'side' => 'left', 'priority' => 1, 'position' => 0,
            'title' => 'Ószövetség', 'reference' => 'Ter 50,9',
        ]);

        $this->get('/TESTTRANS/Ter2')
            ->assertOk()
            ->assertSee('Ószövetség')
            ->assertSee('data-anchor="v_', false)
            ->assertDontSee('margin-note-link', false);
    }

    public function test_the_comparison_of_translations_has_no_notes(): void
    {
        $this->mock(MarginNoteService::class)->shouldNotReceive('forContainers');
        $other = Translation::query()->where('abbrev', '!=', 'TESTTRANS')->first();
        if ($other === null) {
            $other = Translation::query()->where('abbrev', 'TESTTRANS')->firstOrFail()->replicate();
            $other->forceFill(['id' => 1999, 'abbrev' => 'MASIK', 'name' => 'Másik'])->save();
        }
        $definitions = config('translations.definitions');
        config(['translations.definitions' => [...$definitions, $other->abbrev => $definitions['TESTTRANS']], 'translations.ids' => config('translations.ids') + [$other->id => $other->abbrev]]);

        $this->get("/TESTTRANS/Ter2?compare={$other->abbrev}")->assertOk();
    }

    public function test_repeated_import_replaces_the_notes_of_the_chapter(): void
    {
        $this->writeChapter($this->notes());
        $this->import()->assertSuccessful();
        $this->writeChapter([$this->notes()[1]]);
        $this->import()->assertSuccessful();

        $this->assertSame(['Párhuzam'], MarginNote::query()->pluck('title')->all());
    }

    public function test_a_chapter_with_an_inexact_quotation_or_a_missing_phrase_or_picture_is_skipped(): void
    {
        $notes = $this->notes();
        $notes[0]['picture'] = 'nincs-ilyen';
        $notes[1]['excerpt'] = 'nem ez áll ott';
        $notes[2]['phrase'] = 'hiányzó szó';
        $notes[] = ['title' => 'Hiányos'];
        $this->writeChapter($notes);

        $this->import()
            ->expectsOutputToContain('hiányzó kép vagy képadat (nincs-ilyen).')
            ->expectsOutputToContain('az idézet nincs szó szerint a szövegben (Ter 50,9).')
            ->expectsOutputToContain('a kifejezés nincs a versben (hiányzó szó).')
            ->expectsOutputToContain('Hiányos széljegyzet')
            ->assertFailed();

        $this->assertSame(0, MarginNote::query()->count());
    }

    public function test_an_unknown_chapter_is_refused(): void
    {
        $this->artisan('szentiras:import-margin-notes', ['chapters' => ['XXX-1'], '--directory' => $this->directory])
            ->expectsOutputToContain('XXX-1: nincs ilyen adatfájl.')
            ->assertFailed();
    }

    /**
     * The pictures of the published data files have a caption and a free license, and their slugs
     * are not those of other pictures, whose files they would replace.
     */
    public function test_data_files_are_complete(): void
    {
        $shared = json_decode((string) file_get_contents(resource_path('data/pericope-pages/pictures.json')), true);
        $chapterPictures = [];
        foreach (File::glob(resource_path('data/chapter-pictures/*.json')) as $file) {
            $chapterPictures += json_decode((string) file_get_contents($file), true)['pictures'];
        }
        $others = [...$shared, ...$chapterPictures];
        foreach (File::glob(resource_path('data/margin-notes/*.json')) as $file) {
            $chapter = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            foreach ($chapter['notes'] as $note) {
                if (isset($note['picture'])) {
                    $this->assertArrayHasKey($note['picture'], [...$shared, ...$chapter['pictures']], $note['title']);
                }
            }
            foreach ($chapter['pictures'] as $slug => $picture) {
                $this->assertSame($others[$slug] ?? $picture, $picture, $slug);
                $others[$slug] = $picture;
                if (! in_array($picture['license'], ['Közkincs', 'CC0'], true)) {
                    $this->assertNotEmpty($picture['attribution'], $slug);
                    $this->assertNotEmpty($picture['license_url'], $slug);
                }
                $this->assertNotEmpty($picture['title'], $slug);
                $this->assertNotEmpty($picture['alt'], $slug);
                $this->assertStringStartsWith('https://', $picture['source_url'], $slug);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function notes(): array
    {
        return [
            ['side' => 'left', 'priority' => 1, 'verse' => 3, 'phrase' => '100200300', 'title' => 'A szám', 'caption' => 'Felirat', 'body' => 'Tény.', 'source' => 'Forrásmű', 'picture' => 'edenkert'],
            ['side' => 'right', 'priority' => 2, 'verse' => 4, 'phrase' => 'verse', 'title' => 'Párhuzam', 'reference' => 'Ter 50,9', 'excerpt' => 'verse 100105000900'],
            ['side' => 'right', 'priority' => 1, 'verse' => 4, 'phrase' => '100200400', 'title' => 'Katekizmus', 'catechism' => 539, 'excerpt' => 'Pontos idézet.'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $notes
     */
    private function writeChapter(array $notes): void
    {
        File::put("{$this->directory}/GEN-2.json", (string) json_encode([
            'reference' => 'Ter 2',
            'notes' => $notes,
            'pictures' => ['edenkert' => [
                'file' => 'kep.jpg', 'title' => 'Az Édenkert', 'creator' => 'Régi Mester', 'date' => '1500',
                'alt' => 'Festmény egy kertről.', 'license' => 'Közkincs', 'focus' => [20, 30],
            ]],
        ]));
    }

    private function import(): \Illuminate\Testing\PendingCommand
    {
        $command = $this->artisan('szentiras:import-margin-notes', ['--directory' => $this->directory]);
        assert($command instanceof \Illuminate\Testing\PendingCommand);

        return $command;
    }
}
