<?php

namespace Tests\Feature\Services\Catalog;

use App\Enums\HabitableZoneStatus;
use App\Enums\PlanetClass;
use App\Enums\TemperatureBand;
use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use App\Services\Catalog\ExoplanetFilters;
use App\Services\Catalog\ExoplanetSearch;
use App\Services\Catalog\ExoplanetSort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExoplanetSearchTest extends TestCase
{
    use RefreshDatabase;

    private function planet(string $name, array $attributes = [], ?float $distance = 10.0): Exoplanet
    {
        $system = PlanetarySystem::factory()->create(['distance_pc' => $distance]);
        $star = Star::factory()->for($system)->create();

        return Exoplanet::factory()->for($star)->create([
            'planetary_system_id' => $system->id,
            'name' => $name,
            ...$attributes,
        ]);
    }

    /**
     * @return list<string>
     */
    private function names(ExoplanetFilters $filters): array
    {
        return $this->app->make(ExoplanetSearch::class)->query($filters)->pluck('name')->all();
    }

    public function test_it_lists_all_planets_by_name_by_default(): void
    {
        $this->planet('TRAPPIST-1 e');
        $this->planet('51 Peg b');
        $this->planet('Kepler-22 b');

        $this->assertSame(['51 Peg b', 'Kepler-22 b', 'TRAPPIST-1 e'], $this->names(new ExoplanetFilters));
    }

    public function test_it_searches_names_case_insensitively_and_literally(): void
    {
        $this->planet('TRAPPIST-1 e');
        $this->planet('TRAPPIST-1 f');
        $this->planet('Kepler-22 b');
        $this->planet('K2-18 b');

        $this->assertSame(['TRAPPIST-1 e', 'TRAPPIST-1 f'], $this->names(new ExoplanetFilters(query: 'trappist')));
        // "_" and "%" are not wildcards.
        $this->assertSame([], $this->names(new ExoplanetFilters(query: 'K_')));
        $this->assertSame([], $this->names(new ExoplanetFilters(query: '%')));
    }

    public function test_it_finds_planets_by_full_star_names_and_catalogue_identifiers(): void
    {
        $system = PlanetarySystem::factory()->create(['name' => 'tau Cet']);
        $star = Star::factory()->for($system)->create([
            'name' => 'tau Cet', 'hd_name' => 'HD 10700', 'hip_name' => 'HIP 8102', 'tic_id' => 'TIC 419015728',
        ]);
        Exoplanet::factory()->for($star)->create(['planetary_system_id' => $system->id, 'name' => 'tau Cet f']);
        Exoplanet::factory()->for($star)->create(['planetary_system_id' => $system->id, 'name' => 'tau Cet g']);
        $this->planet('Kepler-22 b');

        foreach (['Tau Ceti', 'tau ceti f', 'HD10700', 'hip 8102', 'TIC 419015728'] as $search) {
            $this->assertSame(
                $search === 'tau ceti f' ? ['tau Cet f'] : ['tau Cet f', 'tau Cet g'],
                $this->names(new ExoplanetFilters(query: $search)),
                "search: {$search}",
            );
        }
    }

    public function test_spaces_and_hyphens_in_planet_names_are_optional(): void
    {
        $this->planet('Kepler-22 b');
        $this->planet('TRAPPIST-1 e');

        foreach (['kepler 22b', 'kepler22 b', 'trappist 1e'] as $search) {
            $this->assertCount(1, $this->names(new ExoplanetFilters(query: $search)), "search: {$search}");
        }
    }

    public function test_it_filters_by_derived_values(): void
    {
        $this->planet('Rocky temperate', [
            'planet_class' => PlanetClass::Rocky, 'temperature_band' => TemperatureBand::Temperate,
            'habitable_zone_status' => HabitableZoneStatus::Conservative,
        ]);
        $this->planet('Rocky hot', [
            'planet_class' => PlanetClass::Rocky, 'temperature_band' => TemperatureBand::Hot,
            'habitable_zone_status' => HabitableZoneStatus::TooHot,
        ]);
        $this->planet('Giant', [
            'planet_class' => PlanetClass::GasGiant, 'temperature_band' => TemperatureBand::Hot,
            'habitable_zone_status' => HabitableZoneStatus::Optimistic,
        ]);

        $this->assertSame(['Rocky hot', 'Rocky temperate'], $this->names(new ExoplanetFilters(classes: [PlanetClass::Rocky])));
        $this->assertSame(['Giant', 'Rocky hot'], $this->names(new ExoplanetFilters(bands: [TemperatureBand::Hot])));
        $this->assertSame(['Giant', 'Rocky temperate'], $this->names(new ExoplanetFilters(
            habitableZone: [HabitableZoneStatus::Conservative, HabitableZoneStatus::Optimistic],
        )));
        $this->assertSame(['Rocky hot'], $this->names(new ExoplanetFilters(
            classes: [PlanetClass::Rocky],
            bands: [TemperatureBand::Hot],
        )));
    }

    public function test_it_filters_by_method_year_radius_mass_and_distance(): void
    {
        $this->planet('A', ['discovery_method' => 'Transit', 'discovery_year' => 2016, 'radius_earth' => 1.0, 'mass_earth' => 1.0], 12.4);
        $this->planet('B', ['discovery_method' => 'Radial Velocity', 'discovery_year' => 1995, 'radius_earth' => 14.0, 'mass_earth' => 150.0], 15.5);
        $this->planet('C', ['discovery_method' => 'Transit', 'discovery_year' => 2011, 'radius_earth' => null, 'mass_earth' => null], 190.0);

        $this->assertSame(['A', 'C'], $this->names(new ExoplanetFilters(methods: ['Transit'])));
        $this->assertSame(['A', 'C'], $this->names(new ExoplanetFilters(yearMin: 2000)));
        $this->assertSame(['B', 'C'], $this->names(new ExoplanetFilters(yearMax: 2011)));
        // Planets without the value are excluded by a range filter.
        $this->assertSame(['A'], $this->names(new ExoplanetFilters(radiusMax: 2.0)));
        $this->assertSame(['B'], $this->names(new ExoplanetFilters(massMin: 100.0)));
        $this->assertSame(['A', 'B'], $this->names(new ExoplanetFilters(distanceMax: 20.0)));
    }

    public function test_it_sorts_with_missing_values_last_in_both_directions(): void
    {
        $this->planet('Small', ['radius_earth' => 1.0]);
        $this->planet('Big', ['radius_earth' => 11.0]);
        $this->planet('Unknown', ['radius_earth' => null]);

        $this->assertSame(['Small', 'Big', 'Unknown'], $this->names(new ExoplanetFilters(sort: ExoplanetSort::Radius)));
        $this->assertSame(['Big', 'Small', 'Unknown'], $this->names(new ExoplanetFilters(sort: ExoplanetSort::Radius, descending: true)));
    }

    public function test_it_sorts_by_system_distance(): void
    {
        $this->planet('Far', [], 100.0);
        $this->planet('Near', [], 1.3);

        $this->assertSame(['Near', 'Far'], $this->names(new ExoplanetFilters(sort: ExoplanetSort::Distance)));
    }

    public function test_it_paginates_with_the_distance_and_host_star(): void
    {
        foreach (range(1, 30) as $i) {
            $this->planet(sprintf('Planet %02d', $i), [], 5.0);
        }

        $page = $this->app->make(ExoplanetSearch::class)->paginate(new ExoplanetFilters, 25);

        $this->assertSame(30, $page->total());
        $this->assertCount(25, $page->items());
        $this->assertSame(5.0, (float) $page->items()[0]->distance_pc);
        $this->assertTrue($page->items()[0]->relationLoaded('star'));
    }

    public function test_filters_are_built_from_request_input(): void
    {
        $filters = ExoplanetFilters::fromArray([
            'q' => '  trappist ',
            'class' => ['rocky'],
            'hz' => ['conservative'],
            'year_min' => '2010',
            'radius_max' => '1.5',
            'sort' => 'radius',
            'dir' => 'desc',
        ]);

        $this->assertSame('trappist', $filters->query);
        $this->assertSame([PlanetClass::Rocky], $filters->classes);
        $this->assertSame([HabitableZoneStatus::Conservative], $filters->habitableZone);
        $this->assertSame(2010, $filters->yearMin);
        $this->assertSame(1.5, $filters->radiusMax);
        $this->assertSame(ExoplanetSort::Radius, $filters->sort);
        $this->assertTrue($filters->descending);
        $this->assertNull(ExoplanetFilters::fromArray(['q' => '   '])->query);
    }

    public function test_options_list_methods_by_frequency_and_the_year_range(): void
    {
        $this->planet('A', ['discovery_method' => 'Transit', 'discovery_year' => 2016]);
        $this->planet('B', ['discovery_method' => 'Transit', 'discovery_year' => 2020]);
        $this->planet('C', ['discovery_method' => 'Imaging', 'discovery_year' => 2008]);

        $options = $this->app->make(ExoplanetSearch::class)->options();

        $this->assertSame(['Transit', 'Imaging'], $options['methods']);
        $this->assertSame(['min' => 2008, 'max' => 2020], $options['years']);
    }
}
