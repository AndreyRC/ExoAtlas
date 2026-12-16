<?php

namespace Database\Factories;

use App\Models\PlanetarySystem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanetarySystem>
 */
class PlanetarySystemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('ExoTest-####'),
            'distance_pc' => fake()->randomFloat(4, 1.3, 8500),
            'right_ascension_deg' => fake()->randomFloat(6, 0, 360),
            'declination_deg' => fake()->randomFloat(6, -90, 90),
            'star_count' => 1,
            'planet_count' => fake()->numberBetween(1, 8),
            'last_synced_at' => now(),
        ];
    }

    /**
     * A system with no measured values, as for sparse NASA rows.
     */
    public function withoutMeasurements(): static
    {
        return $this->state(fn () => [
            'distance_pc' => null,
            'right_ascension_deg' => null,
            'declination_deg' => null,
            'star_count' => null,
            'planet_count' => null,
        ]);
    }
}
