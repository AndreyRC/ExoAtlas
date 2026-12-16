<?php

namespace App\Services\Science;

use App\Enums\HabitableZoneStatus;

/**
 * Habitable zone after Kopparapu et al. (2014), 1 Earth-mass case.
 *
 * @see docs/science.md (Habitable Zone)
 */
final class HabitableZoneCalculator
{
    public const MIN_TEMPERATURE_K = 2600.0;

    /**
     * Stars from here up to MIN_TEMPERATURE_K are slightly outside the fit;
     * their results are extrapolated and marked as estimates (TRAPPIST-1, 2566 K).
     */
    public const MIN_EXTRAPOLATED_TEMPERATURE_K = 2500.0;

    public const MAX_TEMPERATURE_K = 7200.0;

    private const SUN_TEMPERATURE_K = 5780.0;

    /**
     * [S_eff☉, a, b, c, d] for each boundary.
     *
     * @var array<string, array{float, float, float, float, float}>
     */
    private const COEFFICIENTS = [
        'recent_venus' => [1.776, 2.136e-4, 2.533e-8, -1.332e-11, -3.097e-15],
        'runaway_greenhouse' => [1.107, 1.332e-4, 1.580e-8, -8.308e-12, -1.931e-15],
        'maximum_greenhouse' => [0.356, 6.171e-5, 1.698e-9, -3.198e-12, -5.575e-16],
        'early_mars' => [0.320, 5.547e-5, 1.526e-9, -2.874e-12, -5.011e-16],
    ];

    /**
     * Effective flux at each boundary, relative to Earth's, or null outside
     * the model's temperature range.
     *
     * @return array<string, float>|null
     */
    public function fluxLimits(?float $effectiveTemperatureK): ?array
    {
        if (! $this->appliesTo($effectiveTemperatureK)) {
            return null;
        }

        $t = $effectiveTemperatureK - self::SUN_TEMPERATURE_K;

        return array_map(
            static fn (array $c): float => $c[0] + $c[1] * $t + $c[2] * $t ** 2 + $c[3] * $t ** 3 + $c[4] * $t ** 4,
            self::COEFFICIENTS,
        );
    }

    /**
     * Whether the star is below the fitted range, so results are extrapolated.
     */
    public function isExtrapolated(float $effectiveTemperatureK): bool
    {
        return $effectiveTemperatureK < self::MIN_TEMPERATURE_K;
    }

    public function appliesTo(?float $effectiveTemperatureK): bool
    {
        return $effectiveTemperatureK !== null
            && $effectiveTemperatureK >= self::MIN_EXTRAPOLATED_TEMPERATURE_K
            && $effectiveTemperatureK <= self::MAX_TEMPERATURE_K;
    }

    public function forStar(?float $effectiveTemperatureK, ?float $luminosityLogSolar): ?HabitableZone
    {
        $limits = $this->fluxLimits($effectiveTemperatureK);

        if ($limits === null || $luminosityLogSolar === null) {
            return null;
        }

        $luminosity = 10 ** $luminosityLogSolar;
        $distance = static fn (float $flux): float => sqrt($luminosity / $flux);

        return new HabitableZone(
            $distance($limits['recent_venus']),
            $distance($limits['runaway_greenhouse']),
            $distance($limits['maximum_greenhouse']),
            $distance($limits['early_mars']),
            $this->isExtrapolated($effectiveTemperatureK),
        );
    }

    /**
     * Status of a planet from the flux it receives. Falls back to L / a²
     * when the flux is missing.
     */
    public function status(
        ?float $insolationFluxEarth,
        ?float $effectiveTemperatureK,
        ?float $semiMajorAxisAu = null,
        ?float $luminosityLogSolar = null,
    ): ?HabitableZoneResult {
        $limits = $this->fluxLimits($effectiveTemperatureK);

        if ($limits === null) {
            return null;
        }

        $isEstimate = $this->isExtrapolated($effectiveTemperatureK);
        $flux = $insolationFluxEarth;

        if ($flux === null && $semiMajorAxisAu !== null && $semiMajorAxisAu > 0 && $luminosityLogSolar !== null) {
            $flux = 10 ** $luminosityLogSolar / $semiMajorAxisAu ** 2;
            $isEstimate = true;
        }

        if ($flux === null) {
            return null;
        }

        $status = match (true) {
            $flux > $limits['recent_venus'] => HabitableZoneStatus::TooHot,
            $flux < $limits['early_mars'] => HabitableZoneStatus::TooCold,
            $flux <= $limits['runaway_greenhouse'] && $flux >= $limits['maximum_greenhouse'] => HabitableZoneStatus::Conservative,
            default => HabitableZoneStatus::Optimistic,
        };

        return new HabitableZoneResult($status, $isEstimate);
    }
}
