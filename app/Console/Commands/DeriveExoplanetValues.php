<?php

namespace App\Console\Commands;

use App\Services\Science\DerivedValuesUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Recomputes derived values (docs/science.md). Runs automatically after
 * every import; run it by hand after changing the rules.
 */
#[Signature('exoatlas:derive')]
#[Description('Recompute derived values (planet class, temperature band, habitable zone status) for all exoplanets')]
class DeriveExoplanetValues extends Command
{
    public function handle(DerivedValuesUpdater $updater): int
    {
        $count = 0;

        $this->components->task('Recomputing derived values', function () use ($updater, &$count): void {
            $count = $updater->updateAll();
        });

        $this->components->info(sprintf('Derived values updated for %s exoplanets.', number_format($count)));

        return self::SUCCESS;
    }
}
