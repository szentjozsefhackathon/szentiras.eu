<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SzentirasHu\Models\Picture;

/**
 * @extends Factory<Picture>
 */
class PictureFactory extends Factory
{
    protected $model = Picture::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'teremtes-'.fake()->unique()->numberBetween(1, 100000),
            'uuid' => (string) Str::uuid(),
            'title' => 'A teremtés',
            'creator' => 'Régi Mester',
            'date' => '1500',
            'holder' => 'Képtár, Budapest',
            'alt' => 'Festmény a teremtésről.',
            'license' => 'Közkincs',
            'license_url' => null,
            'attribution' => null,
            'source_url' => null,
            'width' => 1600,
            'height' => 1200,
            'focus_x' => 50,
            'focus_y' => 50,
        ];
    }
}
