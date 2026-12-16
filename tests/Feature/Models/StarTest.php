<?php

namespace Tests\Feature\Models;

use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_a_star_with_typed_attributes(): void
    {
        // TRAPPIST-1, values as in the NASA archive.
        $star = Star::factory()->create([
            'name' => 'TRAPPIST-1',
            'tic_id' => 'TIC 278892590',
            'spectral_type' => 'M8.0 V',
            'effective_temperature_k' => 2566.0,
            'radius_solar' => 0.1192,
            'mass_solar' => 0.0898,
            'metallicity_dex' => 0.052,
            'metallicity_ratio' => '[Fe/H]',
            'luminosity_log_solar' => -3.25727,
            'surface_gravity_log_cgs' => 5.2396,
            'age_gyr' => 7.6,
        ]);

        $fresh = $star->fresh();

        $this->assertSame('TRAPPIST-1', $fresh->name);
        $this->assertSame('M8.0 V', $fresh->spectral_type);
        $this->assertSame(2566.0, $fresh->effective_temperature_k);
        $this->assertSame(0.1192, $fresh->radius_solar);
        $this->assertSame(-3.25727, $fresh->luminosity_log_solar);
        $this->assertSame(7.6, $fresh->age_gyr);
    }

    public function test_measurements_and_identifiers_are_nullable(): void
    {
        $fresh = Star::factory()->withoutMeasurements()->create()->fresh();

        $this->assertNull($fresh->gaia_dr3_id);
        $this->assertNull($fresh->spectral_type);
        $this->assertNull($fresh->effective_temperature_k);
        $this->assertNull($fresh->luminosity_log_solar);
    }

    public function test_the_name_is_unique(): void
    {
        Star::factory()->create(['name' => '51 Peg']);

        $this->expectException(UniqueConstraintViolationException::class);

        Star::factory()->create(['name' => '51 Peg']);
    }

    public function test_gaia_ids_may_be_shared_by_several_stars(): void
    {
        // HD 41004 A and B share one Gaia DR3 source in the NASA archive.
        $gaia = 'Gaia DR3 4794830231453653888';

        Star::factory()->create(['name' => 'HD 41004 A', 'gaia_dr3_id' => $gaia]);
        Star::factory()->create(['name' => 'HD 41004 B', 'gaia_dr3_id' => $gaia]);

        $this->assertSame(2, Star::where('gaia_dr3_id', $gaia)->count());
    }

    public function test_a_star_belongs_to_a_planetary_system(): void
    {
        $system = PlanetarySystem::factory()->create(['name' => 'TRAPPIST-1']);
        $star = Star::factory()->for($system)->create(['name' => 'TRAPPIST-1']);

        $this->assertTrue($star->planetarySystem->is($system));
        $this->assertTrue($system->stars->first()->is($star));
    }

    public function test_a_star_requires_an_existing_planetary_system(): void
    {
        $this->expectException(QueryException::class);

        Star::factory()->create(['planetary_system_id' => 999999]);
    }

    public function test_deleting_a_system_deletes_its_stars(): void
    {
        $star = Star::factory()->create();

        $star->planetarySystem->delete();

        $this->assertModelMissing($star);
    }
}
