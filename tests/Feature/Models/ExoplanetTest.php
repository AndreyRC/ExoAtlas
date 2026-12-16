<?php

namespace Tests\Feature\Models;

use App\Enums\MassKind;
use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExoplanetTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_a_planet_with_typed_attributes(): void
    {
        // TRAPPIST-1 e, values as in the NASA archive.
        $planet = Exoplanet::factory()->create([
            'name' => 'TRAPPIST-1 e',
            'letter' => 'e',
            'radius_earth' => 0.92,
            'mass_earth' => 0.692,
            'mass_kind' => MassKind::Mass,
            'density_g_cm3' => 4.901605,
            'equilibrium_temperature_k' => 249.7,
            'insolation_flux_earth' => 0.646,
            'orbital_period_days' => 6.101013,
            'semi_major_axis_au' => 0.02925,
            'eccentricity' => 0.0051,
            'inclination_deg' => 89.793,
            'discovery_method' => 'Transit',
            'discovery_year' => 2017,
        ]);

        $fresh = $planet->fresh();

        $this->assertSame('TRAPPIST-1 e', $fresh->name);
        $this->assertSame(0.92, $fresh->radius_earth);
        $this->assertSame(MassKind::Mass, $fresh->mass_kind);
        $this->assertSame(249.7, $fresh->equilibrium_temperature_k);
        $this->assertSame(6.101013, $fresh->orbital_period_days);
        $this->assertSame(2017, $fresh->discovery_year);
        $this->assertTrue($fresh->transit_detected);
        $this->assertFalse($fresh->is_controversial);
    }

    public function test_estimate_flags_and_mass_kind_are_stored(): void
    {
        $fresh = Exoplanet::factory()->withEstimatedValues()->create()->fresh();

        $this->assertTrue($fresh->radius_is_calculated);
        $this->assertTrue($fresh->equilibrium_temperature_is_calculated);
        $this->assertSame(MassKind::CalculatedFromRadius, $fresh->mass_kind);
        $this->assertTrue($fresh->mass_kind->isEstimate());
    }

    public function test_measurements_are_nullable(): void
    {
        $fresh = Exoplanet::factory()->withoutMeasurements()->create()->fresh();

        $this->assertNull($fresh->radius_earth);
        $this->assertNull($fresh->mass_earth);
        $this->assertNull($fresh->mass_kind);
        $this->assertNull($fresh->orbital_period_days);
    }

    public function test_extreme_orbital_periods_are_stored_exactly(): void
    {
        $shortest = Exoplanet::factory()->create(['orbital_period_days' => 0.090706293]);
        $longest = Exoplanet::factory()->create(['orbital_period_days' => 402000000.0]);

        $this->assertSame(0.090706293, $shortest->fresh()->orbital_period_days);
        $this->assertSame(402000000.0, $longest->fresh()->orbital_period_days);
    }

    public function test_the_name_is_unique(): void
    {
        Exoplanet::factory()->create(['name' => '51 Peg b']);

        $this->expectException(UniqueConstraintViolationException::class);

        Exoplanet::factory()->create(['name' => '51 Peg b']);
    }

    public function test_a_planet_belongs_to_its_star_and_system(): void
    {
        $system = PlanetarySystem::factory()->create(['name' => 'TRAPPIST-1']);
        $star = Star::factory()->for($system)->create(['name' => 'TRAPPIST-1']);
        $planet = Exoplanet::factory()->for($star)->create(['name' => 'TRAPPIST-1 e']);

        $this->assertTrue($planet->star->is($star));
        $this->assertTrue($planet->planetarySystem->is($system));
        $this->assertTrue($star->exoplanets->first()->is($planet));
        $this->assertTrue($system->exoplanets->first()->is($planet));
    }

    public function test_the_star_must_belong_to_the_planets_system(): void
    {
        $star = Star::factory()->create();
        $otherSystem = PlanetarySystem::factory()->create();

        $this->expectException(QueryException::class);

        Exoplanet::factory()->create([
            'star_id' => $star->id,
            'planetary_system_id' => $otherSystem->id,
        ]);
    }

    public function test_deleting_a_system_deletes_its_stars_and_planets(): void
    {
        $planet = Exoplanet::factory()->create();
        $star = $planet->star;

        $planet->planetarySystem->delete();

        $this->assertModelMissing($star);
        $this->assertModelMissing($planet);
    }
}
