<?php

namespace Tests\Feature\Console;

use App\Models\Exoplanet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportExoplanetsTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = __DIR__.'/../../Fixtures/nasa/pscomppars-sample.csv';

    public function test_it_imports_the_archive_and_prints_a_summary(): void
    {
        Http::fake(['*' => Http::response(file_get_contents(self::FIXTURE))]);

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Planetary systems')
            ->expectsOutputToContain('3 (3 new, 0 updated)')
            ->assertSuccessful();

        $this->assertSame(3, Exoplanet::count());

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('3 (0 new, 3 updated)')
            ->assertSuccessful();
    }

    public function test_it_lists_skipped_rows(): void
    {
        $csv = file_get_contents(self::FIXTURE);
        Http::fake(['*' => Http::response(str_replace('"Mass"', '"New kind"', $csv))]);

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Skipped rows (details are in the log)')
            ->expectsOutputToContain('unknown pl_bmassprov: New kind')
            ->assertSuccessful();

        $this->assertSame(0, Exoplanet::count());
    }

    public function test_it_fails_when_the_archive_rejects_the_request(): void
    {
        Http::fake(['*' => Http::response(
            '<VOTABLE><INFO name="QUERY_STATUS" value="ERROR">Table not found</INFO></VOTABLE>',
            400,
        )]);

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Table not found')
            ->assertFailed();
    }
}
