<?php

namespace Database\Factories;

use App\Enums\MassKind;
use App\Models\Exoplanet;
use App\Models\Star;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exoplanet>
 */
class ExoplanetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'star_id' => Star::factory(),
            // Always the star's own system, as the composite foreign key requires.
            'planetary_system_id' => fn (array $attributes) => Star::findOrFail($attributes['star_id'])->planetary_system_id,
            'name' => fake()->unique()->bothify('ExoTest-#### b'),
            'letter' => 'b',
            'radius_earth' => fake()->randomFloat(3, 0.3, 25),
            'radius_is_calculated' => false,
            'radius_limit' => 0,
            'mass_earth' => fake()->randomFloat(3, 0.02, 5000),
            'mass_kind' => MassKind::Mass,
            'mass_limit' => 0,
            'density_g_cm3' => fake()->randomFloat(3, 0.1, 12),
            'equilibrium_temperature_k' => fake()->randomFloat(1, 50, 3000),
            'equilibrium_temperature_is_calculated' => false,
            'insolation_flux_earth' => fake()->randomFloat(3, 0.01, 5000),
            'orbital_period_days' => fake()->randomFloat(5, 0.1, 5000),
            'semi_major_axis_au' => fake()->randomFloat(5, 0.01, 50),
            'eccentricity' => fake()->randomFloat(4, 0, 0.9),
            'inclination_deg' => fake()->randomFloat(3, 0, 90),
            'discovery_method' => fake()->randomElement(['Transit', 'Radial Velocity', 'Microlensing', 'Imaging']),
            'discovery_year' => fake()->numberBetween(1992, 2026),
            'discovery_facility' => fake()->randomElement(['Kepler', 'TESS', 'La Silla Observatory']),
            'discovery_publication_month' => fake()->date('Y-m'),
            'transit_detected' => true,
            'radial_velocity_detected' => false,
            'imaging_detected' => false,
            'astrometry_detected' => false,
            'is_controversial' => false,
            'last_synced_at' => now(),
        ];
    }

    /**
     * A planet whose physical values are NASA estimates.
     */
    public function withEstimatedValues(): static
    {
        return $this->state(fn () => [
            'radius_is_calculated' => true,
            'mass_kind' => MassKind::CalculatedFromRadius,
            'equilibrium_temperature_is_calculated' => true,
        ]);
    }

    /**
     * A planet with no measured values, as for sparse NASA rows.
     */
    public function withoutMeasurements(): static
    {
        return $this->state(fn () => [
            'radius_earth' => null,
            'radius_limit' => null,
            'mass_earth' => null,
            'mass_kind' => null,
            'mass_limit' => null,
            'density_g_cm3' => null,
            'equilibrium_temperature_k' => null,
            'insolation_flux_earth' => null,
            'orbital_period_days' => null,
            'semi_major_axis_au' => null,
            'eccentricity' => null,
            'inclination_deg' => null,
        ]);
    }
}
