<?php

namespace App\Console\Commands;

use App\Services\Import\ExoplanetCatalogImporter;
use App\Services\Import\ImportResult;
use App\Services\Nasa\ExoplanetArchiveException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('exoatlas:import')]
#[Description('Import confirmed exoplanets from the NASA Exoplanet Archive (pscomppars)')]
class ImportExoplanets extends Command
{
    /**
     * Skipped rows listed in the output; all of them are in the log.
     */
    private const SKIPPED_SHOWN = 10;

    public function handle(ExoplanetCatalogImporter $importer): int
    {
        $this->components->info('Importing confirmed exoplanets from the NASA Exoplanet Archive.');

        $started = microtime(true);
        $result = null;

        try {
            $this->components->task('Downloading and importing pscomppars', function () use ($importer, &$result): void {
                $result = $importer->import();
            });
        } catch (ExoplanetArchiveException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->summary($result, microtime(true) - $started);

        return self::SUCCESS;
    }

    private function summary(ImportResult $result, float $seconds): void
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
