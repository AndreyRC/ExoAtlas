<?php

namespace Tests\Feature\Services\Science;

use App\Enums\HabitableZoneStatus;
use App\Enums\MassKind;
use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;
use App\Enums\TemperatureBand;
use App\Models\Exoplanet;
use App\Models\Star;
use App\Services\Science\DerivedValuesUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DerivedValuesUpdaterTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_class_and_band_for_every_planet(): void
    {
        $earthLike = Exoplanet::factory()->create([
            'radius_earth' => 0.92, 'radius_limit' => 0, 'radius_is_calculated' => false,
            'equilibrium_temperature_k' => 249.7, 'equilibrium_temperature_is_calculated' => false,
        ]);
        $hotJupiter = Exoplanet::factory()->create([
            'radius_earth' => 14.1, 'radius_limit' => 0, 'radius_is_calculated' => true,
            'equilibrium_temperature_k' => 1328.9, 'equilibrium_temperature_is_calculated' => true,
        ]);
        $rvOnly = Exoplanet::factory()->create([
            'radius_earth' => null, 'radius_limit' => null,
            'mass_earth' => 1.07, 'mass_kind' => MassKind::MinimumMass, 'mass_limit' => 0,
            'equilibrium_temperature_k' => null, 'equilibrium_temperature_is_calculated' => false,
        ]);
        $unknown = Exoplanet::factory()->withoutMeasurements()->create();

        $this->assertSame(4, $this->app->make(DerivedValuesUpdater::class)->updateAll());

        $earthLike->refresh();
        $this->assertSame(PlanetClass::Rocky, $earthLike->planet_class);
        $this->assertSame(PlanetClassBasis::Radius, $earthLike->planet_class_basis);
        $this->assertFalse($earthLike->planet_class_is_estimate);
        $this->assertSame(TemperatureBand::Temperate, $earthLike->temperature_band);
        $this->assertFalse($earthLike->temperature_band_is_estimate);

        $hotJupiter->refresh();
        $this->assertSame(PlanetClass::GasGiant, $hotJupiter->planet_class);
        $this->assertTrue($hotJupiter->planet_class_is_estimate);
        $this->assertSame(TemperatureBand::Hot, $hotJupiter->temperature_band);
        $this->assertTrue($hotJupiter->temperature_band_is_estimate);

        $rvOnly->refresh();
        $this->assertSame(PlanetClass::Rocky, $rvOnly->planet_class);
        $this->assertSame(PlanetClassBasis::MinimumMass, $rvOnly->planet_class_basis);
        $this->assertNull($rvOnly->temperature_band);

        $unknown->refresh();
        $this->assertNull($unknown->planet_class);
        $this->assertNull($unknown->planet_class_basis);
        $this->assertNull($unknown->temperature_band);
    }

    public function test_it_stores_the_habitable_zone_status_from_the_host_star(): void
    {
        $sunLike = Star::factory()->create(['effective_temperature_k' => 5780.0, 'luminosity_log_solar' => 0.0]);
        $whiteDwarf = Star::factory()->create(['effective_temperature_k' => 12000.0, 'luminosity_log_solar' => -2.0]);

        $temperate = Exoplanet::factory()->for($sunLike)->create([
            'planetary_system_id' => $sunLike->planetary_system_id, 'insolation_flux_earth' => 1.0,
        ]);
        $fromDistance = Exoplanet::factory()->for($sunLike)->create([
            'planetary_system_id' => $sunLike->planetary_system_id, 'insolation_flux_earth' => null, 'semi_major_axis_au' => 0.05,
        ]);
        $outsideModel = Exoplanet::factory()->for($whiteDwarf)->create([
            'planetary_system_id' => $whiteDwarf->planetary_system_id, 'insolation_flux_earth' => 1.0,
        ]);

        $this->app->make(DerivedValuesUpdater::class)->updateAll();

        $this->assertSame(HabitableZoneStatus::Conservative, $temperate->refresh()->habitable_zone_status);
        $this->assertFalse($temperate->habitable_zone_status_is_estimate);
        $this->assertSame(HabitableZoneStatus::TooHot, $fromDistance->refresh()->habitable_zone_status);
        $this->assertTrue($fromDistance->habitable_zone_status_is_estimate);
        $this->assertNull($outsideModel->refresh()->habitable_zone_status);
    }

    public function test_it_clears_values_that_no_longer_apply(): void
    {
        $planet = Exoplanet::factory()->create(['radius_earth' => 1.0, 'radius_limit' => 0]);
        $this->app->make(DerivedValuesUpdater::class)->updateAll();

        $planet->update(['radius_earth' => null, 'mass_earth' => null, 'mass_kind' => null]);
        $this->artisan('exoatlas:derive')
            ->expectsOutputToContain('Derived values updated for 1 exoplanets')
            ->assertSuccessful();

        $this->assertNull($planet->refresh()->planet_class);
    }
}
