<?php

namespace Tests\Feature\Services\Import;

use App\Enums\MassKind;
use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use App\Services\Import\ExoplanetCatalogImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ExoplanetCatalogImporterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Real pscomppars rows (51 Peg b, TRAPPIST-1 b and e), downloaded with
     * PscompparsQuery on 2026-12-16.
     */
    private const FIXTURE = __DIR__.'/../../../Fixtures/nasa/pscomppars-sample.csv';

    private function importer(): ExoplanetCatalogImporter
    {
        return $this->app->make(ExoplanetCatalogImporter::class);
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function fixtureRows(): array
    {
        $lines = array_map(
            static fn (string $line): array => str_getcsv($line, escape: ''),
            file(self::FIXTURE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
        $header = array_shift($lines);

        return array_map(
            static fn (array $fields): array => array_map(
                static fn (string $value): ?string => $value === '' ? null : $value,
                array_combine($header, $fields),
            ),
            $lines,
        );
    }

    /**
     * A valid row based on TRAPPIST-1 e.
     *
     * @param  array<string, string|null>  $overrides
     * @return array<string, string|null>
     */
    private function row(array $overrides = []): array
    {
        return [...$this->fixtureRows()[2], ...$overrides];
    }

    public function test_it_downloads_and_imports_the_archive(): void
    {
        Http::fake(['*' => Http::response(file_get_contents(self::FIXTURE))]);
        $syncedAt = Carbon::parse('2026-12-16 12:00:00');

        $result = $this->importer()->import($syncedAt);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request['query'], ' from pscomppars'));
        $this->assertSame([3, 2, 2, 3, 3, []], [
            $result->rowsRead, $result->systems, $result->stars, $result->planets, $result->planetsCreated, $result->skipped,
        ]);

        $system = PlanetarySystem::where('name', 'TRAPPIST-1')->sole();
        $this->assertSame(12.42988881, $system->distance_pc);
        $this->assertSame(7, $system->planet_count);
        $this->assertTrue($system->last_synced_at->equalTo($syncedAt));

        $star = Star::where('name', 'TRAPPIST-1')->sole();
        $this->assertSame($system->id, $star->planetary_system_id);
        $this->assertSame('M8.0 V', $star->spectral_type);
        $this->assertSame(2566.0, $star->effective_temperature_k);
        $this->assertSame(-3.25727, $star->luminosity_log_solar);
        $this->assertNull($star->hd_name);

        $planet = Exoplanet::where('name', 'TRAPPIST-1 e')->sole();
        $this->assertSame($star->id, $planet->star_id);
        $this->assertSame($system->id, $planet->planetary_system_id);
        $this->assertSame('e', $planet->letter);
        $this->assertSame(0.92, $planet->radius_earth);
        $this->assertFalse($planet->radius_is_calculated);
        $this->assertSame(0.692, $planet->mass_earth);
        $this->assertSame(MassKind::Mass, $planet->mass_kind);
        $this->assertSame(249.7, $planet->equilibrium_temperature_k);
        $this->assertSame(6.101013, $planet->orbital_period_days);
        $this->assertSame('Transit', $planet->discovery_method);
        $this->assertSame(2017, $planet->discovery_year);
        $this->assertSame('2017-02', $planet->discovery_publication_month);
        $this->assertTrue($planet->transit_detected);
        $this->assertFalse($planet->radial_velocity_detected);

        $peg = Exoplanet::where('name', '51 Peg b')->sole();
        $this->assertTrue($peg->radius_is_calculated);
        $this->assertTrue($peg->equilibrium_temperature_is_calculated);
        $this->assertTrue($peg->radial_velocity_detected);
    }

    public function test_importing_again_updates_rows_without_duplicating_them(): void
    {
        $this->importer()->importRows($this->fixtureRows(), Carbon::parse('2026-12-01'));
        $ids = Exoplanet::orderBy('name')->pluck('id', 'name')->all();

        $rows = $this->fixtureRows();
        $rows[2]['pl_rade'] = '0.95';
        $result = $this->importer()->importRows($rows, Carbon::parse('2026-12-16'));

        $this->assertSame(0, $result->planetsCreated);
        $this->assertSame(3, $result->planetsUpdated());
        $this->assertSame(2, PlanetarySystem::count());
        $this->assertSame(2, Star::count());
        $this->assertSame($ids, Exoplanet::orderBy('name')->pluck('id', 'name')->all());
        $this->assertSame(0.95, Exoplanet::where('name', 'TRAPPIST-1 e')->value('radius_earth'));
        $this->assertSame(3, Exoplanet::where('last_synced_at', Carbon::parse('2026-12-16'))->count());
    }

    public function test_a_value_removed_by_nasa_is_cleared(): void
    {
        $this->importer()->importRows([$this->row()], Carbon::now());
        $this->importer()->importRows([$this->row(['pl_rade' => null, 'st_age' => null, 'sy_dist' => null])], Carbon::now());

        $this->assertNull(Exoplanet::sole()->radius_earth);
        $this->assertNull(Star::sole()->age_gyr);
        $this->assertNull(PlanetarySystem::sole()->distance_pc);
    }

    public function test_planets_missing_from_the_archive_are_kept(): void
    {
        $this->importer()->importRows($this->fixtureRows(), Carbon::parse('2026-12-01'));
        $this->importer()->importRows([$this->row()], Carbon::parse('2026-12-16'));

        $this->assertSame(3, Exoplanet::count());
        $this->assertTrue(Exoplanet::where('name', '51 Peg b')->value('last_synced_at')->equalTo(Carbon::parse('2026-12-01')));
    }

    public function test_invalid_rows_are_skipped_and_logged(): void
    {
        Log::spy();

        $result = $this->importer()->importRows([
            $this->row(),
            $this->row(['pl_name' => null]),
            $this->row(['pl_name' => 'TRAPPIST-1 x', 'hostname' => '']),
            $this->row(['pl_name' => 'TRAPPIST-1 y', 'pl_bmassprov' => 'Something new']),
            $this->row(['pl_name' => 'TRAPPIST-1 z', 'pl_orbper' => 'n/a']),
            $this->row(),
        ], Carbon::now());

        $this->assertSame(6, $result->rowsRead);
        $this->assertSame(1, $result->planets);
        $this->assertSame([
            ['row' => 2, 'planet' => null, 'reason' => 'missing pl_name'],
            ['row' => 3, 'planet' => 'TRAPPIST-1 x', 'reason' => 'missing hostname'],
            ['row' => 4, 'planet' => 'TRAPPIST-1 y', 'reason' => 'unknown pl_bmassprov: Something new'],
            ['row' => 5, 'planet' => 'TRAPPIST-1 z', 'reason' => 'pl_orbper is not a number: n/a'],
            ['row' => 6, 'planet' => 'TRAPPIST-1 e', 'reason' => 'duplicate pl_name'],
        ], $result->skipped);
        $this->assertSame(['TRAPPIST-1 e'], Exoplanet::pluck('name')->all());
        Log::shouldHaveReceived('warning')->times(5);
    }

    public function test_star_values_use_the_most_frequent_value_among_the_host_planets(): void
    {
        $this->importer()->importRows([
            $this->row(['pl_name' => 'TRAPPIST-1 c', 'st_teff' => '2600', 'st_age' => null]),
            $this->row(['pl_name' => 'TRAPPIST-1 b', 'st_teff' => '2566', 'st_age' => null]),
            $this->row(['pl_name' => 'TRAPPIST-1 d', 'st_teff' => '2566', 'st_age' => '7.6']),
        ], Carbon::now());

        $star = Star::sole();
        $this->assertSame(2566.0, $star->effective_temperature_k);
        // Null values do not count: the only reported age wins.
        $this->assertSame(7.6, $star->age_gyr);
    }

    public function test_ties_go_to_the_alphabetically_first_planet_whatever_the_row_order(): void
    {
        $this->importer()->importRows([
            $this->row(['pl_name' => 'TRAPPIST-1 c', 'st_mass' => '0.09', 'sy_dist' => '12.5']),
            $this->row(['pl_name' => 'TRAPPIST-1 b', 'st_mass' => '0.0898', 'sy_dist' => '12.43']),
        ], Carbon::now());

        $this->assertSame(0.0898, Star::sole()->mass_solar);
        $this->assertSame(12.43, PlanetarySystem::sole()->distance_pc);
    }

    public function test_an_empty_download_imports_nothing(): void
    {
        $result = $this->importer()->importRows([], Carbon::now());

        $this->assertSame([0, 0, 0, 0], [$result->rowsRead, $result->systems, $result->stars, $result->planets]);
        $this->assertSame(0, PlanetarySystem::count());
    }
}
