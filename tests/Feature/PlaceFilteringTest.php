<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use SzentirasHu\Test\Common\TestCase;
use SzentirasHu\Data\Entity\Place;

class PlaceFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_with_coordinates_scope_filters_places_without_lon_lat(): void
    {
        // Create a place with coordinates
        Place::create([
            'external_id' => 'test1',
            'type' => 'city',
            'friendly_id' => 'Jerusalem',
            'comment' => null,
            'lon_lat' => '35.2383,31.7683',
        ]);

        // Create a place without coordinates
        Place::create([
            'external_id' => 'test2',
            'type' => 'city',
            'friendly_id' => 'Unknown Place',
            'comment' => null,
            'lon_lat' => null,
        ]);

        // Create another place with coordinates
        Place::create([
            'external_id' => 'test3',
            'type' => 'mountain',
            'friendly_id' => 'Mount Sinai',
            'comment' => null,
            'lon_lat' => '33.9731,28.3547',
        ]);

        // Test that withCoordinates scope returns only places with coordinates
        $placesWithCoordinates = Place::withCoordinates()->get();

        $this->assertCount(2, $placesWithCoordinates);
        $this->assertTrue($placesWithCoordinates->every(fn ($place) => $place->lon_lat !== null));
        $this->assertTrue($placesWithCoordinates->pluck('friendly_id')->contains('Jerusalem'));
        $this->assertTrue($placesWithCoordinates->pluck('friendly_id')->contains('Mount Sinai'));
        $this->assertFalse($placesWithCoordinates->pluck('friendly_id')->contains('Unknown Place'));
    }

    public function test_show_place_details_excludes_places_without_coordinates(): void
    {
        $place1 = Place::create([
            'external_id' => 'test1',
            'type' => 'city',
            'friendly_id' => 'Jerusalem',
            'comment' => null,
            'lon_lat' => '35.2383,31.7683',
        ]);

        $place2 = Place::create([
            'external_id' => 'test2',
            'type' => 'city',
            'friendly_id' => 'Unknown Place',
            'comment' => null,
            'lon_lat' => null,
        ]);

        // Request details for both places
        $response = $this->get("/place/{$place1->id},{$place2->id}");

        $response->assertStatus(200);
        $this->assertStringContainsString('Jerusalem', $response->getContent());
        $this->assertStringNotContainsString('Unknown Place', $response->getContent());
    }

    public function test_place_details_give_the_hungarian_name_and_the_type(): void
    {
        $jerusalem = Place::create([
            'external_id' => 'a15257a',
            'type' => 'settlement',
            'friendly_id' => 'Jerusalem',
            'comment' => null,
            'lon_lat' => '35.234167,31.776667',
        ]);

        $html = $this->get("/place/{$jerusalem->id}")->assertOk()->json();

        preg_match('#<script[^>]*id="placeMapData">(.*?)</script>#s', $html, $matches);
        $this->assertSame([[
            'lat' => '31.776667',
            'lon' => '35.234167',
            'name' => 'Jeruzsálem',
            'type' => 'settlement',
        ]], json_decode($matches[1], true));
    }

    public function test_a_place_without_a_hungarian_name_keeps_the_english_one_without_its_number(): void
    {
        $this->assertSame('Aphek', (new Place(['external_id' => 'none', 'friendly_id' => 'Aphek 9']))->name);
        $this->assertSame('Beth-anath', (new Place(['external_id' => 'none', 'friendly_id' => 'Beth-anath']))->name);
    }

    public function test_the_background_tiles_exist_for_jerusalem_at_every_zoom(): void
    {
        foreach (range(3, 14) as $zoom) {
            $column = (int) ((35.234167 + 180) / 360 * 2 ** $zoom);
            $row = (int) ((1 - asinh(tan(deg2rad(31.776667))) / M_PI) / 2 * 2 ** $zoom);
            $this->assertFileExists(public_path("img/terkep/{$zoom}/{$column}/{$row}.webp"));
        }
    }

    public function test_the_hungarian_names_are_clean(): void
    {
        $names = json_decode((string) file_get_contents(resource_path('data/place-names.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertGreaterThan(1200, count($names));
        foreach ($names as $externalId => $name) {
            $this->assertMatchesRegularExpression('/^a[0-9a-f]{6}$/', $externalId);
            $this->assertMatchesRegularExpression('/^\p{Lu}[\p{L} ()-]+$/u', $name);
        }
    }
}
