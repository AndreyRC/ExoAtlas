<?php

namespace Tests\Feature\Http;

use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StarShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_a_star_with_its_planets_and_habitable_zone(): void
    {
        $system = PlanetarySystem::factory()->create(['name' => '51 Peg', 'distance_pc' => 15.4614, 'planet_count' => 1]);
        $star = Star::factory()->for($system)->create([
            'name' => '51 Peg', 'effective_temperature_k' => 5761.0, 'luminosity_log_solar' => 0.13631, 'spectral_type' => 'G5V',
        ]);
        Exoplanet::factory()->for($star)->create(['planetary_system_id' => $system->id, 'name' => '51 Peg b', 'semi_major_axis_au' => 0.052]);

        $this->get('/stars/51%20Peg')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('stars/Show')
                ->where('star.name', '51 Peg')
                ->where('star.spectral_type', 'G5V')
                ->where('star.colour', fn (string $colour) => str_starts_with($colour, '#ff'))
                ->where('star.source_url', 'https://exoplanetarchive.ipac.caltech.edu/overview/51%20Peg')
                ->where('system.distance.value', 15.4614)
                ->where('habitableZoneApplies', true)
                ->where('habitableZone.conservative_inner_au', fn (float $au) => $au > 1.05 && $au < 1.2)
                ->has('planets', 1)
                ->where('planets.0.name', '51 Peg b')
                ->where('planets.0.distance.value', 15.4614)
                ->where('planets.0.semi_major_axis.value', 0.052)
            );
    }

    public function test_the_habitable_zone_is_marked_as_not_applicable_outside_the_model(): void
    {
        Star::factory()->create(['name' => 'PSR B1257+12', 'effective_temperature_k' => null, 'luminosity_log_solar' => null]);

        $this->get('/stars/'.rawurlencode('PSR B1257+12'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('star.colour', null)
                ->where('habitableZone', null)
                ->where('habitableZoneApplies', false)
                ->where('planets', [])
            );
    }

    public function test_an_unknown_star_is_not_found(): void
    {
        $this->get('/stars/Nowhere')->assertNotFound();
    }
}
