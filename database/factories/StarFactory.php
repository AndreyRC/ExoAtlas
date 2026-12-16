<?php

namespace Database\Factories;

use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Star>
 */
class StarFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'planetary_system_id' => PlanetarySystem::factory(),
            'name' => fake()->unique()->bothify('ExoTest-Star-####'),
            'hd_name' => null,
            'hip_name' => null,
            'tic_id' => 'TIC '.fake()->numerify('#########'),
            'gaia_dr3_id' => 'Gaia DR3 '.fake()->numerify('###################'),
            'spectral_type' => fake()->randomElement(['G2 V', 'K5 V', 'M3.5 V', 'F8 V']),
            'effective_temperature_k' => fake()->randomFloat(0, 2500, 7500),
            'radius_solar' => fake()->randomFloat(4, 0.1, 3),
            'mass_solar' => fake()->randomFloat(4, 0.08, 2.5),
            'metallicity_dex' => fake()->randomFloat(3, -0.5, 0.5),
            'metallicity_ratio' => '[Fe/H]',
            'luminosity_log_solar' => fake()->randomFloat(4, -3.5, 1.5),
            'surface_gravity_log_cgs' => fake()->randomFloat(3, 3.5, 5.3),
            'age_gyr' => fake()->randomFloat(2, 0.1, 12),
            'last_synced_at' => now(),
        ];
    }

    /**
     * A star with no measured parameters, as for sparse NASA rows.
     */
    public function withoutMeasurements(): static
    {
        return $this->state(fn () => [
            'tic_id' => null,
            'gaia_dr3_id' => null,
            'spectral_type' => null,
            'effective_temperature_k' => null,
            'radius_solar' => null,
            'mass_solar' => null,
            'metallicity_dex' => null,
            'metallicity_ratio' => null,
            'luminosity_log_solar' => null,
            'surface_gravity_log_cgs' => null,
            'age_gyr' => null,
        ]);
    }
}
