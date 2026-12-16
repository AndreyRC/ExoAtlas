<?php

namespace App\Services\Science;

use App\Enums\MassKind;
use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;
use App\Enums\TemperatureBand;

/**
 * Planet class and temperature band from measured values. Returns null
 * instead of guessing when the inputs are missing.
 *
 * @see docs/science.md (Planet Class, Temperature Band)
 */
final class PlanetClassifier
{
    public function classify(
        ?float $radiusEarth,
        ?int $radiusLimit,
        bool $radiusIsCalculated,
        ?float $massEarth,
        ?MassKind $massKind,
        ?int $massLimit,
    ): ?PlanetClassification {
        if ($radiusEarth !== null && ($radiusLimit ?? 0) === 0) {
            return new PlanetClassification(
                PlanetClass::fromRadius($radiusEarth),
                PlanetClassBasis::Radius,
                $radiusIsCalculated,
            );
        }

        // An upper mass limit (1) cannot place a planet in a class.
        if ($massEarth === null || $massKind === null || $massKind === MassKind::CalculatedFromRadius || $massLimit === 1) {
            return null;
        }

        // A minimum mass and a lower limit (-1) both say "at least this mass".
        $isLowerBound = $massKind === MassKind::MinimumMass || $massLimit === -1;

        return new PlanetClassification(
            PlanetClass::fromMass($massEarth),
            $isLowerBound ? PlanetClassBasis::MinimumMass : PlanetClassBasis::Mass,
            false,
        );
    }

    public function temperatureBand(?float $equilibriumTemperatureK): ?TemperatureBand
    {
        return $equilibriumTemperatureK === null
            ? null
            : TemperatureBand::fromEquilibriumTemperature($equilibriumTemperatureK);
    }
}
