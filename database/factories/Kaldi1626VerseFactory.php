<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SzentirasHu\Models\Kaldi1626Verse;

/**
 * @extends Factory<Kaldi1626Verse>
 */
class Kaldi1626VerseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usx_code' => 'JHN',
            'chapter' => 1,
            'verse' => fake()->unique()->numberBetween(1, 999),
            'original' => 'KEzdetben vala az íge, és az íge Iſtennél vala.',
            'normalized' => 'Kezdetben vala az ige, és az ige Istennél vala.',
        ];
    }
}
