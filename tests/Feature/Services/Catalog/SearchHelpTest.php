<?php

namespace Tests\Feature\Services\Catalog;

use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use App\Services\Catalog\SearchHelp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchHelpTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $planets
     */
    private function system(string $star, array $planets): void
    {
        $system = PlanetarySystem::factory()->create();
        $host = Star::factory()->for($system)->create(['name' => $star]);

        foreach ($planets as $planet) {
            Exoplanet::factory()->for($host)->create(['planetary_system_id' => $system->id, 'name' => $planet]);
        }
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function solarSystemQueries(): array
    {
        return [
            'plain' => ['earth', 'Earth'],
            'capitalised' => ['Mars', 'Mars'],
            'with article' => ['the Moon', 'Moon'],
            'with "planet"' => ['planet Jupiter', 'Jupiter'],
            'surrounding spaces' => ['  sun ', 'Sun'],
            'exoplanet' => ['Kepler-22 b', null],
            'partial word' => ['ear', null],
        ];
    }

    #[DataProvider('solarSystemQueries')]
    public function test_it_recognises_solar_system_names(string $query, ?string $expected): void
    {
        $this->assertSame($expected, (new SearchHelp)->solarSystemBody($query));
    }

    public function test_it_suggests_close_star_names(): void
    {
        $this->system('TRAPPIST-1', ['TRAPPIST-1 e', 'TRAPPIST-1 f']);
        $this->system('Kepler-22', ['Kepler-22 b']);

        $suggestions = (new SearchHelp)->suggestions('trapist');

        $this->assertSame([['name' => 'TRAPPIST-1', 'url' => '/stars/TRAPPIST-1', 'kind' => 'star']], $suggestions);
    }

    public function test_it_suggests_translated_and_corrected_star_names(): void
    {
        $this->system('Proxima Cen', ['Proxima Cen b']);
        $this->system('51 Peg', ['51 Peg b']);

        $this->assertSame('Proxima Cen', (new SearchHelp)->suggestions('proxima centaury')[0]['name'] ?? null);
        $this->assertSame('51 Peg', (new SearchHelp)->suggestions('51 pegasy')[0]['name'] ?? null);
    }

    public function test_a_closer_planet_is_suggested_before_its_star(): void
    {
        $this->system('Kepler-22', ['Kepler-22 b']);

        $suggestions = (new SearchHelp)->suggestions('kepler 22 bb');

        $this->assertSame('Kepler-22 b', $suggestions[0]['name']);
        $this->assertSame('planet', $suggestions[0]['kind']);
        $this->assertSame('/planets/Kepler-22%20b', $suggestions[0]['url']);
    }

    public function test_unrelated_and_very_short_queries_get_no_suggestions(): void
    {
        $this->system('TRAPPIST-1', ['TRAPPIST-1 e']);

        $this->assertSame([], (new SearchHelp)->suggestions('xyz'));
        $this->assertSame([], (new SearchHelp)->suggestions('tr'));
        $this->assertSame([], (new SearchHelp)->suggestions('completely unrelated'));
    }

    public function test_it_returns_at_most_five_suggestions(): void
    {
        foreach (range(1, 8) as $number) {
            $this->system("Kepler-1{$number}", []);
        }

        $this->assertCount(5, (new SearchHelp)->suggestions('kepler 10'));
    }
}
