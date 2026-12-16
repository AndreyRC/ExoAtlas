<?php

namespace Tests\Feature\Console;

use App\Enums\ImportRunStatus;
use App\Enums\PlanetClass;
use App\Models\Exoplanet;
use App\Models\ImportRun;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportExoplanetsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Real pscomppars rows: 51 Peg b, TRAPPIST-1 b and TRAPPIST-1 e.
     */
    private const FIXTURE = __DIR__.'/../../Fixtures/nasa/pscomppars-sample.csv';

    private function fakeArchive(?string $csv = null): void
    {
        Http::fake(['*' => Http::response($csv ?? file_get_contents(self::FIXTURE))]);
    }

    public function test_it_imports_the_archive_and_prints_a_summary(): void
    {
        $this->fakeArchive();

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Planetary systems')
            ->expectsOutputToContain('3 (3 new, 0 updated)')
            ->assertSuccessful();

        $this->assertSame(3, Exoplanet::count());
        // Derived values are recomputed as part of the import.
        $this->assertSame(PlanetClass::Rocky, Exoplanet::where('name', 'TRAPPIST-1 e')->sole()->planet_class);

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('3 (0 new, 3 updated)')
            ->assertSuccessful();
    }

    public function test_it_records_a_successful_run(): void
    {
        $this->fakeArchive();

        $this->artisan('exoatlas:import')->assertSuccessful();

        $run = ImportRun::sole();
        $this->assertSame('pscomppars', $run->source);
        $this->assertSame(ImportRunStatus::Succeeded, $run->status);
        $this->assertNotNull($run->finished_at);
        $this->assertSame([3, 2, 2, 3, 3, 0, 0], [
            $run->rows_read, $run->systems, $run->stars, $run->planets, $run->planets_created,
            $run->stale_planets, $run->skipped_count,
        ]);
        $this->assertSame([], $run->skipped_rows);
        $this->assertNull($run->error);
        $this->assertSame(3, Exoplanet::where('last_synced_at', $run->started_at)->count());
    }

    public function test_it_lists_and_records_skipped_rows(): void
    {
        $this->fakeArchive(str_replace('"Mass"', '"New kind"', file_get_contents(self::FIXTURE)));

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Skipped rows (details are in the log)')
            ->expectsOutputToContain('unknown pl_bmassprov: New kind')
            ->assertSuccessful();

        $this->assertSame(0, Exoplanet::count());
        $run = ImportRun::sole();
        $this->assertSame(3, $run->skipped_count);
        $this->assertSame('unknown pl_bmassprov: New kind', $run->skipped_rows[0]['reason']);
    }

    public function test_planets_no_longer_in_the_archive_are_counted_as_stale_and_kept(): void
    {
        $retracted = Exoplanet::factory()->create(['name' => 'Retracted b', 'last_synced_at' => now()->subWeek()]);
        $this->fakeArchive();

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Stale planets')
            ->assertSuccessful();

        $this->assertSame(1, ImportRun::sole()->stale_planets);
        $this->assertModelExists($retracted);
    }

    public function test_it_fails_and_records_the_error_when_the_archive_rejects_the_request(): void
    {
        Http::fake(['*' => Http::response(
            '<VOTABLE><INFO name="QUERY_STATUS" value="ERROR">Table not found</INFO></VOTABLE>',
            400,
        )]);

        $this->artisan('exoatlas:import')
            ->expectsOutputToContain('Table not found')
            ->assertFailed();

        $run = ImportRun::sole();
        $this->assertSame(ImportRunStatus::Failed, $run->status);
        $this->assertNotNull($run->finished_at);
        $this->assertStringContainsString('Table not found', $run->error);
        $this->assertNull($run->planets);
    }

    public function test_the_import_is_scheduled_daily(): void
    {
        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            static fn (Event $event): bool => str_contains((string) $event->command, 'exoatlas:import'),
        ));

        $this->assertCount(1, $events);
        $this->assertSame('30 4 * * *', $events[0]->expression);
        $this->assertSame('UTC', $events[0]->timezone);
        $this->assertTrue($events[0]->withoutOverlapping);
    }
}
