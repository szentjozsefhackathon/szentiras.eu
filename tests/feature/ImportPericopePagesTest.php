<?php

namespace SzentirasHu\Test;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\FamousPassage;
use SzentirasHu\Models\Picture;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class ImportPericopePagesTest extends FastDatabaseTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->directory = storage_path('framework/testing/pericope-pages-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        $this->writePictures([50, 50]);
        Storage::disk('local')->put('pericope-pictures/kep.jpg', $this->jpeg());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_creates_a_draft_with_its_scenes_notes_and_picture_files(): void
    {
        $this->writePage($this->page());

        $this->import()->assertSuccessful();

        $passage = FamousPassage::query()->where('slug', 'pihenes')->with(['scenes.picture', 'notes'])->firstOrFail();
        $this->assertFalse($passage->is_active);
        $this->assertFalse($passage->is_famous);
        $this->assertSame(['GEN', 2], [$passage->usx_code, $passage->chapter_from]);
        $this->assertCount(1, $passage->scenes);
        $this->assertSame([2, 3], [$passage->notes[0]->chapter, $passage->notes[0]->verse]);

        $picture = $passage->scenes[0]->picture;
        $this->assertSame([400, 300], [$picture->width, $picture->height]);
        foreach (['original', 'large.jpg', 'small.jpg', 'share.jpg'] as $file) {
            Storage::disk('local')->assertExists("pictures/{$picture->uuid}/{$file}");
        }
        $this->assertSame([1200, 630], array_slice((array) getimagesizefromstring(
            (string) Storage::disk('local')->get("pictures/{$picture->uuid}/share.jpg")
        ), 0, 2));
    }

    public function test_key_verse_is_stored_when_it_exists(): void
    {
        $this->writePage([...$this->page(), 'key_verse' => 'Ter 2,3']);
        $this->import()->assertSuccessful();
        $this->assertSame('Ter 2,3', FamousPassage::query()->where('slug', 'pihenes')->firstOrFail()->key_verse);

        $this->writePage([...$this->page(), 'key_verse' => 'Ter 2,99']);
        $this->import()->expectsOutputToContain('A kulcsvers nem található')->assertFailed();
    }

    public function test_share_picture_carries_the_name_of_the_site_in_its_bottom_left_corner(): void
    {
        $white = imagecreatetruecolor(1200, 630);
        imagefill($white, 0, 0, (int) imagecolorallocate($white, 255, 255, 255));
        ob_start();
        imagejpeg($white);
        Storage::disk('local')->put('pericope-pictures/kep.jpg', (string) ob_get_clean());
        $this->writePage($this->page());

        $this->import()->assertSuccessful();

        $share = imagecreatefromstring((string) Storage::disk('local')->get('pictures/'.Picture::query()->firstOrFail()->uuid.'/share.jpg'));
        $this->assertNotFalse($share);
        $brightness = fn (int $x, int $y): float => array_sum(array_slice(imagecolorsforindex($share, (int) imagecolorat($share, $x, $y)), 0, 3)) / 3;
        $this->assertLessThan(60, $brightness(8, 622), 'the corner is shaded');
        $this->assertGreaterThan(250, $brightness(1190, 622), 'the rest of the picture is unchanged');
        $this->assertGreaterThan(250, $brightness(8, 100), 'the rest of the picture is unchanged');
        $lettering = 0;
        for ($x = 44; $x < 380; $x++) {
            $lettering += $brightness($x, 570) > 200 ? 1 : 0;
        }
        $this->assertGreaterThan(30, $lettering, 'the name is written in light letters');
    }

    public function test_repeated_import_replaces_the_content_and_keeps_the_picture_files(): void
    {
        $this->writePage($this->page());
        $this->import()->assertSuccessful();
        $uuid = Picture::query()->firstOrFail()->uuid;

        $this->writePage([...$this->page(), 'occasion' => 'Másik ünnep']);
        $this->import(['--publish' => true])->assertSuccessful();

        $passage = FamousPassage::query()->where('slug', 'pihenes')->firstOrFail();
        $this->assertTrue($passage->hasPublicPicturePage());
        $this->assertSame('Másik ünnep', $passage->occasion);
        $this->assertSame(1, $passage->scenes()->count());
        $this->assertSame($uuid, Picture::query()->firstOrFail()->uuid);

        $this->writePictures([10, 90]);
        $this->import()->assertSuccessful();
        $this->assertNotSame($uuid, Picture::query()->firstOrFail()->uuid);
        Storage::disk('local')->assertMissing("pictures/{$uuid}/share.jpg");
    }

    public function test_famous_passage_keeps_its_own_texts_and_is_not_switched_over(): void
    {
        FamousPassage::factory()->create(['slug' => 'pihenes', 'name' => 'Saját név', 'reference' => 'Ter 2,3-4']);
        $this->writePage($this->page());

        $this->import()->assertSuccessful();

        $passage = FamousPassage::query()->where('slug', 'pihenes')->firstOrFail();
        $this->assertSame('Saját név', $passage->name);
        $this->assertTrue($passage->is_active);
        $this->assertFalse($passage->is_illustrated);
        $this->assertSame(1, $passage->scenes()->count());
    }

    public function test_texts_of_a_famous_passage_are_replaced_only_by_those_in_the_file(): void
    {
        FamousPassage::factory()->create(['slug' => 'pihenes', 'reference' => 'Ter 2,3-4', 'introduction' => 'Saját bevezető', 'content' => 'Régi magyarázat']);
        $this->writePage([...$this->page(), 'content' => 'Rövid magyarázat']);

        $this->import()->assertSuccessful();

        $passage = FamousPassage::query()->where('slug', 'pihenes')->firstOrFail();
        $this->assertSame(['Saját bevezető', 'Rövid magyarázat'], [$passage->introduction, $passage->content]);
    }

    public function test_page_with_an_inexact_quotation_or_phrase_is_refused(): void
    {
        $page = $this->page();
        $page['scenes'][0]['excerpt'] = 'nincs ilyen mondat';
        $page['notes'][0]['phrase'] = 'nincs ilyen szó';
        $page['notes'][0]['picture'] = 'ismeretlen';
        $this->writePage($page);

        $this->import()
            ->expectsOutputToContain('az idézet nincs szó szerint a szövegben')
            ->expectsOutputToContain('a kifejezés nincs a versben')
            ->expectsOutputToContain('hiányzó kép')
            ->assertFailed();

        $this->assertSame(0, FamousPassage::query()->count());
    }

    public function test_every_shipped_page_has_captions_licenses_and_complete_notes(): void
    {
        $directory = resource_path('data/pericope-pages');
        $pictures = json_decode((string) file_get_contents("{$directory}/pictures.json"), true, flags: JSON_THROW_ON_ERROR);
        foreach ($pictures as $slug => $picture) {
            foreach (['file', 'title', 'alt', 'license', 'source_url', 'focus'] as $key) {
                $this->assertNotEmpty($picture[$key] ?? null, "{$slug}: {$key}");
            }
            $this->assertTrue($picture['license'] === 'Közkincs' || isset($picture['attribution']), "{$slug}: attribution");
        }
        foreach (File::glob("{$directory}/*.json") as $file) {
            if (basename($file) === 'pictures.json') {
                continue;
            }
            $page = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $this->assertNotEmpty($page['scenes'], $file);
            foreach ([...$page['scenes'], ...$page['notes']] as $item) {
                $this->assertTrue(! isset($item['picture']) || isset($pictures[$item['picture']]), $file);
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function import(array $options = []): \Illuminate\Testing\PendingCommand
    {
        $command = $this->artisan('szentiras:import-pericope-pages', ['--directory' => $this->directory, ...$options]);
        assert($command instanceof \Illuminate\Testing\PendingCommand);

        return $command;
    }

    /**
     * @return array<string, mixed>
     */
    private function page(): array
    {
        return [
            'name' => 'A pihenés',
            'reference' => 'Ter 2,3-4',
            'occasion' => 'Próbaünnep',
            'scenes' => [['placement' => 'before', 'side' => 'right', 'picture' => 'kep', 'reference' => 'Ter 2,3', 'excerpt' => 'verse 100']],
            'notes' => [['kind' => 'fact', 'verse' => '2,3', 'phrase' => 'verse', 'title' => 'Vers', 'body' => 'Tény.']],
        ];
    }

    /**
     * @param array<string, mixed> $page
     */
    private function writePage(array $page): void
    {
        File::put("{$this->directory}/pihenes.json", (string) json_encode($page));
    }

    /**
     * @param array{0: int, 1: int} $focus
     */
    private function writePictures(array $focus): void
    {
        File::put("{$this->directory}/pictures.json", (string) json_encode([
            'kep' => ['file' => 'kep.jpg', 'title' => 'Kép', 'alt' => 'Egy kép.', 'license' => 'Közkincs', 'focus' => $focus],
        ]));
    }

    private function jpeg(): string
    {
        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }
}
