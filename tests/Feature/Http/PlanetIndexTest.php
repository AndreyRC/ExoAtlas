<?php

namespace Tests\Feature\Http;

use App\Enums\MassKind;
use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;
use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlanetIndexTest extends TestCase
{
    use RefreshDatabase;

    private function planet(string $name, array $attributes = []): Exoplanet
    {
        $system = PlanetarySystem::factory()->create(['distance_pc' => 12.43]);
        $star = Star::factory()->for($system)->create(['effective_temperature_k' => 2566.0]);

        return Exoplanet::factory()->for($star)->create(['planetary_system_id' => $system->id, 'name' => $name, ...$attributes]);
    }

    public function test_it_renders_the_catalogue_with_presented_planets(): void
    {
        $this->planet('TRAPPIST-1 e', [
            'radius_earth' => 0.92, 'radius_is_calculated' => false, 'radius_limit' => 0,
            'mass_earth' => 0.692, 'mass_kind' => MassKind::Mass, 'mass_limit' => 0,
            'planet_class' => PlanetClass::Rocky, 'planet_class_basis' => PlanetClassBasis::Radius,
        ]);

        $this->get('/planets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('planets/Index')
                ->where('planets.total', 1)
                ->where('planets.data.0.name', 'TRAPPIST-1 e')
                ->where('planets.data.0.url', '/planets/TRAPPIST-1%20e')
                ->where('planets.data.0.host.colour', fn (string $colour) => str_starts_with($colour, '#ff'))
                ->where('planets.data.0.planet_class', ['value' => 'rocky', 'label' => 'Rocky', 'estimate' => false, 'atLeast' => false])
                ->where('planets.data.0.radius', ['value' => 0.92, 'unit' => 'R⊕', 'estimate' => false, 'bound' => null, 'note' => null])
                ->where('planets.data.0.distance.value', 12.43)
                ->where('filters.sort', 'name')
                ->has('options.classes', 4)
                ->has('options.methods')
                ->has('options.sorts', 7)
            );
    }

    public function test_minimum_masses_and_estimates_are_labelled(): void
    {
        $this->planet('RV planet', [
            'mass_earth' => 1.07, 'mass_kind' => MassKind::MinimumMass, 'mass_limit' => 0,
            'planet_class' => PlanetClass::Rocky, 'planet_class_basis' => PlanetClassBasis::MinimumMass,
        ]);
        $this->planet('Transit planet', [
            'mass_earth' => 5.0, 'mass_kind' => MassKind::CalculatedFromRadius, 'mass_limit' => 0,
            'radius_earth' => 1.8, 'radius_limit' => 1,
        ]);

        $this->get('/planets')->assertInertia(fn (Assert $page) => $page
            ->where('planets.data.0.name', 'RV planet')
            ->where('planets.data.0.mass.bound', 'min')
            ->where('planets.data.0.mass.note', 'minimum mass')
            ->where('planets.data.0.planet_class.atLeast', true)
            ->where('planets.data.1.mass.estimate', true)
            ->where('planets.data.1.radius.bound', 'max')
        );
    }

    public function test_it_applies_filters_from_the_query_string(): void
    {
        $this->planet('TRAPPIST-1 e', ['planet_class' => PlanetClass::Rocky]);
        $this->planet('51 Peg b', ['planet_class' => PlanetClass::GasGiant]);

        $this->get('/planets?q=trappist&class[]=rocky&sort=radius&dir=desc')
            ->assertInertia(fn (Assert $page) => $page
                ->where('planets.total', 1)
                ->where('filters.q', 'trappist')
                ->where('filters.class', ['rocky'])
                ->where('filters.sort', 'radius')
                ->where('filters.dir', 'desc')
            );
    }

    public function test_invalid_parameters_are_ignored(): void
    {
        $this->planet('TRAPPIST-1 e');

        $this->get('/planets?class[]=moon&year_min=abc&sort=nonsense&q=trappist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('planets.total', 1)
                ->where('filters.class', [])
                ->where('filters.year_min', null)
                ->where('filters.sort', 'name')
                ->where('filters.q', 'trappist')
            );
    }

    public function test_search_help_is_only_sent_when_a_search_finds_nothing(): void
    {
        $this->planet('TRAPPIST-1 e');

        $this->get('/planets?q=trappist')->assertInertia(fn (Assert $page) => $page->where('searchHelp', null));
        $this->get('/planets?class[]=gas_giant')->assertInertia(fn (Assert $page) => $page
            ->where('planets.total', 0)
            ->where('searchHelp', null)
        );
    }

    public function test_searching_a_solar_system_planet_explains_it(): void
    {
        $this->planet('TRAPPIST-1 e');

        $this->get('/planets?q=Earth')->assertInertia(fn (Assert $page) => $page
            ->where('planets.total', 0)
            ->where('searchHelp.solarSystem', 'Earth')
            ->has('searchHelp.suggestions')
        );
    }

    public function test_a_misspelled_search_suggests_names(): void
    {
        $this->planet('TRAPPIST-1 e');

        $this->get('/planets?q=trapist-1e')->assertInertia(fn (Assert $page) => $page
            ->where('planets.total', 0)
            ->where('searchHelp.solarSystem', null)
            ->where('searchHelp.suggestions.0.name', 'TRAPPIST-1 e')
            ->where('searchHelp.suggestions.0.url', '/planets/TRAPPIST-1%20e')
        );
    }
}
