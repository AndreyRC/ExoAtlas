<?php

namespace Tests\Feature\Http;

use App\Enums\HabitableZoneStatus;
use App\Enums\MassKind;
use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlanetShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_a_planet_with_its_star_system_and_siblings(): void
    {
        $system = PlanetarySystem::factory()->create(['name' => 'TRAPPIST-1', 'distance_pc' => 12.43, 'planet_count' => 7]);
        $star = Star::factory()->for($system)->create([
            'name' => 'TRAPPIST-1', 'effective_temperature_k' => 2566.0, 'luminosity_log_solar' => -3.25727,
            'radius_solar' => 0.1192, 'spectral_type' => 'M8.0 V', 'hd_name' => null, 'hip_name' => null,
            'tic_id' => 'TIC 278892590', 'gaia_dr3_id' => null,
        ]);
        $attributes = ['planetary_system_id' => $system->id];
        Exoplanet::factory()->for($star)->create([...$attributes, 'name' => 'TRAPPIST-1 f', 'semi_major_axis_au' => 0.0385]);
        Exoplanet::factory()->for($star)->create([...$attributes, 'name' => 'TRAPPIST-1 b', 'semi_major_axis_au' => 0.0115]);
        Exoplanet::factory()->for($star)->create([
            ...$attributes,
            'name' => 'TRAPPIST-1 e',
            'semi_major_axis_au' => 0.02925,
            'mass_earth' => 0.692,
            'mass_kind' => MassKind::Mass,
            'mass_limit' => 0,
            'discovery_facility' => 'Multiple Observatories',
            'discovery_publication_month' => '2017-02',
            'transit_detected' => true,
            'radial_velocity_detected' => false,
            'imaging_detected' => false,
            'astrometry_detected' => false,
            'habitable_zone_status' => HabitableZoneStatus::Conservative,
        ]);

        $this->get('/planets/TRAPPIST-1%20e')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('planets/Show')
                ->where('planet.name', 'TRAPPIST-1 e')
                ->where('planet.distance.value', 12.43)
                ->where('planet.mass.value', 0.692)
                ->where('planet.semi_major_axis.value', 0.02925)
                ->where('planet.discovery.facility', 'Multiple Observatories')
                ->where('planet.discovery.detections', ['Transit'])
                ->where('planet.habitable_zone.label', 'In the habitable zone')
                ->where('planet.star.name', 'TRAPPIST-1')
                ->where('planet.star.url', '/stars/TRAPPIST-1')
                ->where('planet.star.spectral_type', 'M8.0 V')
                ->where('planet.star.identifiers', ['TIC 278892590'])
                ->where('planet.habitable_zone_limits.is_estimate', true)
                ->where('planet.siblings.0.name', 'TRAPPIST-1 b')
                ->where('planet.siblings.1.name', 'TRAPPIST-1 e')
                ->where('planet.siblings.1.current', true)
                ->where('planet.siblings.2.name', 'TRAPPIST-1 f')
                ->where('planet.source_url', 'https://exoplanetarchive.ipac.caltech.edu/overview/TRAPPIST-1')
            );
    }

    public function test_names_with_special_characters_resolve(): void
    {
        Exoplanet::factory()->create(['name' => "Teegarden's Star c"]);
        Exoplanet::factory()->create(['name' => 'BD+20 594 b']);

        $this->get('/planets/'.rawurlencode("Teegarden's Star c"))->assertOk();
        $this->get('/planets/'.rawurlencode('BD+20 594 b'))->assertOk();
    }

    public function test_an_unknown_planet_is_not_found(): void
    {
        $this->get('/planets/Nowhere%20b')->assertNotFound();
    }
}
