<?php

namespace Tests\Feature;

use App\Enums\HabitableZoneStatus;
use App\Enums\ImportRunStatus;
use App\Enums\PlanetClass;
use App\Models\Exoplanet;
use App\Models\ImportRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_renders_with_an_empty_catalogue(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('name', config('app.name'))
                ->where('stats.planets', 0)
                ->where('stats.lastSync', null)
                ->where('featured', [])
                ->where('recent', [])
            );
    }

    public function test_it_shows_statistics_featured_planets_and_recent_discoveries(): void
    {
        Exoplanet::factory()->create([
            'name' => '51 Peg b', 'discovery_publication_month' => '1995-11', 'discovery_year' => 1995,
            'planet_class' => PlanetClass::GasGiant,
        ]);
        Exoplanet::factory()->create([
            'name' => 'TRAPPIST-1 e', 'discovery_publication_month' => '2017-02', 'discovery_year' => 2017,
            'planet_class' => PlanetClass::Rocky, 'habitable_zone_status' => HabitableZoneStatus::Conservative,
        ]);
        Exoplanet::factory()->create(['name' => 'New b', 'discovery_publication_month' => '2026-11', 'discovery_year' => 2026]);
        ImportRun::create([
            'source' => 'pscomppars', 'status' => ImportRunStatus::Succeeded,
            'started_at' => '2026-12-16 21:00:00', 'finished_at' => '2026-12-16 21:00:24',
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.planets', 3)
                ->where('stats.systems', 3)
                ->where('stats.rocky', 1)
                ->where('stats.habitableZone', 1)
                ->where('stats.latestYear', 2026)
                ->where('stats.lastSync', fn (string $date) => str_starts_with($date, '2026-12-16'))
                // Featured planets keep the curated order.
                ->where('featured.0.name', 'TRAPPIST-1 e')
                ->where('featured.1.name', '51 Peg b')
                ->where('recent.0.name', 'New b')
                ->has('recent', 3)
            );
    }

    public function test_the_about_page_renders(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('About'));
    }
}
