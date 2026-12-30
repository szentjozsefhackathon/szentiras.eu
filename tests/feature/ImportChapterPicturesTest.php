<?php

namespace SzentirasHu\Test;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Data\Entity\Verse;
use SzentirasHu\Models\ChapterPicture;
use SzentirasHu\Models\Picture;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class ImportChapterPicturesTest extends FastDatabaseTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->directory = storage_path('framework/testing/chapter-pictures-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        Verse::query()->where(['book_id' => 99101, 'chapter' => 2, 'numv' => '3'])->update(['numv' => '1']);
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

    public function test_the_picture_of_a_chapter_is_shown_on_the_page_of_the_book(): void
    {
        $this->writeBook('GEN', [2 => 'edenkert']);

        $this->import()->assertSuccessful();

        $picture = Picture::query()->where('slug', 'edenkert')->firstOrFail();
        $this->get('/TESTTRANS/Ter')
            ->assertOk()
            ->assertSee($picture->url('small'), false)
            ->assertSee('alt="Festmény egy kertről."', false)
            ->assertSee('object-position: 20% 30%', false)
            ->assertSee('Régi Mester: Az Édenkert, 1500');
    }

    public function test_the_picture_of_the_chapter_is_behind_the_header_of_its_text(): void
    {
        $this->writeBook('GEN', [2 => 'edenkert']);
        $this->import()->assertSuccessful();
        $picture = Picture::query()->where('slug', 'edenkert')->firstOrFail();

        foreach (['/TESTTRANS/Ter2', '/TESTTRANS/Ter2,1'] as $address) {
            $this->get($address)
                ->assertOk()
                ->assertSee('class="reading-background"', false)
                ->assertSee($picture->url('large'), false)
                ->assertSee('A fejléc képe: Régi Mester: Az Édenkert, 1500');
        }
    }

    public function test_the_picture_of_the_chapter_is_the_picture_of_the_link_preview(): void
    {
        $this->writeBook('GEN', [2 => 'edenkert']);
        $this->import()->assertSuccessful();
        $picture = Picture::query()->where('slug', 'edenkert')->firstOrFail();

        foreach (['/TESTTRANS/Ter2', '/TESTTRANS/Ter2,1'] as $address) {
            $this->get($address)
                ->assertOk()
                ->assertSee('<meta property="og:image" content="'.$picture->url('share').'">', false)
                ->assertSee('<meta property="og:image:alt" content="Festmény egy kertről.">', false)
                ->assertDontSee('img/biblia.jpg', false);
        }
    }

    public function test_the_text_of_a_chapter_without_a_picture_has_no_background(): void
    {
        $this->get('/TESTTRANS/Ter2')
            ->assertOk()
            ->assertDontSee('reading-background', false)
            ->assertSee('<meta property="og:image" content="'.asset('img/biblia.jpg').'">', false);
    }

    public function test_the_photographer_and_the_license_are_named_when_the_license_requires_it(): void
    {
        $this->writeBook('GEN', [2 => 'edenkert'], [
            'license' => 'CC BY 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
            'attribution' => 'Fényképész Fanni',
        ]);

        $this->import()->assertSuccessful();

        $this->get('/TESTTRANS/Ter')
            ->assertOk()
            ->assertSee('· Fotó: Fényképész Fanni · <a href="https://creativecommons.org/licenses/by/4.0/"', false);
    }

    public function test_an_unknown_creator_and_holder_are_left_out_of_the_caption(): void
    {
        $this->writeBook('GEN', [2 => 'edenkert'], ['creator' => '', 'holder' => '']);

        $this->import()->assertSuccessful();

        $this->assertSame('Az Édenkert, 1500', Picture::query()->where('slug', 'edenkert')->firstOrFail()->caption());
    }

    public function test_a_chapter_without_a_picture_is_listed_without_one(): void
    {
        $this->get('/TESTTRANS/Ter')
            ->assertOk()
            ->assertSee('class="home-card chapter-plain"', false)
            ->assertSee('aria-label="2. fejezet"', false)
            ->assertDontSee('home-card-picture', false);
    }

    public function test_repeated_import_removes_the_chapters_missing_from_the_file(): void
    {
        $this->writeBook('GEN', [1 => 'edenkert', 2 => 'edenkert']);
        $this->import()->assertSuccessful();
        $this->writeBook('GEN', [2 => 'edenkert']);
        $this->import()->assertSuccessful();

        $this->assertSame([2], ChapterPicture::query()->pluck('chapter')->all());
        $this->assertSame(1, Picture::query()->count());
    }

    public function test_a_book_with_an_unknown_picture_is_skipped(): void
    {
        $this->writeBook('GEN', [1 => 'edenkert', 2 => 'nincs-ilyen']);

        $this->import()->expectsOutputToContain('2. fejezet: hiányzó kép vagy képadat (nincs-ilyen).')->assertFailed();

        $this->assertSame(0, ChapterPicture::query()->count());
    }

    public function test_an_unknown_book_is_refused(): void
    {
        $this->writeBook('XXX', [1 => 'edenkert']);

        $this->import()->expectsOutputToContain('Ismeretlen könyv.')->assertFailed();
        $this->artisan('szentiras:import-chapter-pictures', ['books' => ['MAT'], '--directory' => $this->directory])
            ->expectsOutputToContain('MAT: nincs ilyen adatfájl.')
            ->assertFailed();
    }

    /**
     * Every chapter of the published data files has a caption and a free license. A picture used
     * by several books has the same data in each of them.
     */
    public function test_data_files_are_complete(): void
    {
        $shared = json_decode((string) file_get_contents(resource_path('data/pericope-pages/pictures.json')), true);
        $pictures = [];
        foreach (File::glob(resource_path('data/chapter-pictures/*.json')) as $file) {
            $book = json_decode((string) file_get_contents($file), true);
            foreach ($book['chapters'] as $chapter => $slug) {
                $this->assertArrayHasKey($slug, [...$shared, ...$book['pictures']], basename($file)." {$chapter}");
            }
            foreach ($book['pictures'] as $slug => $picture) {
                $this->assertArrayNotHasKey($slug, $shared, $slug);
                $this->assertSame($pictures[$slug] ?? $picture, $picture, $slug);
                $pictures[$slug] = $picture;
                if (! in_array($picture['license'], ['Közkincs', 'CC0'], true)) {
                    $this->assertStringStartsWith('CC BY', $picture['license'], $slug);
                    $this->assertNotEmpty($picture['attribution'], $slug);
                    $this->assertNotEmpty($picture['license_url'], $slug);
                }
                $this->assertNotEmpty($picture['title'], $slug);
                $this->assertNotEmpty($picture['alt'], $slug);
                $this->assertStringStartsWith('https://', $picture['source_url'], $slug);
            }
        }
    }

    private function import(): \Illuminate\Testing\PendingCommand
    {
        $command = $this->artisan('szentiras:import-chapter-pictures', ['--directory' => $this->directory]);
        assert($command instanceof \Illuminate\Testing\PendingCommand);

        return $command;
    }

    /**
     * @param array<int, string> $chapters
     * @param array<string, string> $pictureData
     */
    private function writeBook(string $usxCode, array $chapters, array $pictureData = []): void
    {
        File::put("{$this->directory}/{$usxCode}.json", (string) json_encode([
            'chapters' => (object) $chapters,
            'pictures' => ['edenkert' => [
                'file' => 'kep.jpg',
                'title' => 'Az Édenkert',
                'creator' => 'Régi Mester',
                'date' => '1500',
                'alt' => 'Festmény egy kertről.',
                'license' => 'Közkincs',
                'focus' => [20, 30],
                ...$pictureData,
            ]],
        ]));
    }
}
