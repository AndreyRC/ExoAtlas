<?php

namespace App\Console\Commands;

use App\Enums\ImportRunStatus;
use App\Models\Exoplanet;
use App\Models\ImportRun;
use App\Services\Import\ExoplanetCatalogImporter;
use App\Services\Import\ImportResult;
use App\Services\Nasa\ExoplanetArchiveException;
use App\Services\Science\DerivedValuesUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Imports `pscomppars`, recomputes derived values (docs/science.md) and
 * records the run in `import_runs`. Runs daily
 * through the scheduler (routes/console.php) and can be run by hand.
 *
 * Planets that the archive no longer lists are never deleted here: they are
 * counted as stale, and removing them is a manual decision.
 */
#[Signature('exoatlas:import')]
#[Description('Import confirmed exoplanets from the NASA Exoplanet Archive (pscomppars)')]
class ImportExoplanets extends Command
{
    /**
     * Skipped rows listed in the output; all of them are in the log.
     */
    private const SKIPPED_SHOWN = 10;

    public function handle(ExoplanetCatalogImporter $importer, DerivedValuesUpdater $derivedValues): int
    {
        $this->components->info('Importing confirmed exoplanets from the NASA Exoplanet Archive.');

        // Whole seconds, so the value compares equal after a round trip through the database.
        $startedAt = Carbon::now()->startOfSecond();
        $run = ImportRun::create([
            'source' => 'pscomppars',
            'status' => ImportRunStatus::Running,
            'started_at' => $startedAt,
        ]);

        $result = null;

        try {
            $this->components->task('Downloading and importing pscomppars', function () use ($importer, $startedAt, &$result): void {
                $result = $importer->import($startedAt);
            });

            $this->components->task('Recomputing derived values', fn () => $derivedValues->updateAll());
        } catch (Throwable $exception) {
            $run->update([
                'status' => ImportRunStatus::Failed,
                'finished_at' => Carbon::now(),
                'error' => $exception->getMessage(),
            ]);

            if (! $exception instanceof ExoplanetArchiveException) {
                throw $exception;
            }

            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $stale = Exoplanet::query()
            ->where(fn ($query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<', $startedAt))
            ->count();

        $run->update([
            'status' => ImportRunStatus::Succeeded,
            'finished_at' => Carbon::now(),
            'rows_read' => $result->rowsRead,
            'systems' => $result->systems,
            'stars' => $result->stars,
            'planets' => $result->planets,
            'planets_created' => $result->planetsCreated,
            'stale_planets' => $stale,
            'skipped_count' => count($result->skipped),
            'skipped_rows' => $result->skipped,
        ]);

        $this->summary($result, $stale, $startedAt->diffInSeconds($run->finished_at));

        return self::SUCCESS;
    }

    private function summary(ImportResult $result, int $stale, float $seconds): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('Rows read', number_format($result->rowsRead));
        $this->components->twoColumnDetail('Planetary systems', number_format($result->systems));
        $this->components->twoColumnDetail('Stars', number_format($result->stars));
        $this->components->twoColumnDetail('Exoplanets', sprintf(
            '%s (%s new, %s updated)',
            number_format($result->planets),
            number_format($result->planetsCreated),
            number_format($result->planetsUpdated()),
        ));
        $this->components->twoColumnDetail('Skipped rows', number_format(count($result->skipped)));
        $this->components->twoColumnDetail('Stale planets (no longer in the archive, kept)', number_format($stale));
        $this->components->twoColumnDetail('Duration', sprintf('%.1f s', $seconds));

        if ($result->skipped === []) {
            return;
        }

        $this->newLine();
        $this->components->warn('Skipped rows (details are in the log):');
        $this->table(
            ['Row', 'Planet', 'Reason'],
            array_map(
                static fn (array $skip): array => [$skip['row'], $skip['planet'] ?? '—', $skip['reason']],
                array_slice($result->skipped, 0, self::SKIPPED_SHOWN),
            ),
        );

        if (count($result->skipped) > self::SKIPPED_SHOWN) {
            $this->line(sprintf('  … and %d more.', count($result->skipped) - self::SKIPPED_SHOWN));
        }
    }
}
