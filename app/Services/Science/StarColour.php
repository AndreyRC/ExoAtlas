<?php

namespace App\Services\Science;

/**
 * Approximate colour of a black body as seen by the human eye.
 *
 * Planck spectrum, weighted by the CIE 1931 2° colour matching functions
 * (analytic fit of Wyman, Sloan & Shirley 2013), converted to sRGB (D65).
 *
 * @see docs/science.md (Star Colour)
 */
final class StarColour
{
    private const MIN_TEMPERATURE_K = 1000.0;

    private const MAX_TEMPERATURE_K = 40000.0;

    /** Second radiation constant hc/k in nm·K. */
    private const C2 = 1.4387769e7;

    public function hex(?float $effectiveTemperatureK): ?string
    {
        if ($effectiveTemperatureK === null || $effectiveTemperatureK <= 0) {
            return null;
        }

        return sprintf('#%02x%02x%02x', ...$this->rgb($effectiveTemperatureK));
    }

    /**
     * @return array{int, int, int} sRGB channels 0–255, brightest channel 255.
     */
    public function rgb(float $effectiveTemperatureK): array
    {
        $temperature = max(self::MIN_TEMPERATURE_K, min(self::MAX_TEMPERATURE_K, $effectiveTemperatureK));

        $x = $y = $z = 0.0;

        for ($lambda = 380; $lambda <= 780; $lambda += 5) {
            $radiance = 1 / ($lambda ** 5 * (exp(self::C2 / ($lambda * $temperature)) - 1));
            $x += $radiance * self::xBar($lambda);
            $y += $radiance * self::yBar($lambda);
            $z += $radiance * self::zBar($lambda);
        }

        $linear = [
            max(0.0, 3.2406 * $x - 1.5372 * $y - 0.4986 * $z),
            max(0.0, -0.9689 * $x + 1.8758 * $y + 0.0415 * $z),
            max(0.0, 0.0557 * $x - 0.2040 * $y + 1.0570 * $z),
        ];

        $max = max($linear);

        return array_map(
            static fn (float $channel): int => (int) round(255 * self::gamma($channel / $max)),
            $linear,
        );
    }

    private static function gamma(float $linear): float
    {
        return $linear <= 0.0031308 ? 12.92 * $linear : 1.055 * $linear ** (1 / 2.4) - 0.055;
    }

    private static function lobe(float $lambda, float $mean, float $sigmaLeft, float $sigmaRight): float
    {
        $t = ($lambda - $mean) / ($lambda < $mean ? $sigmaLeft : $sigmaRight);

        return exp(-0.5 * $t * $t);
    }

    private static function xBar(float $lambda): float
    {
        return 1.056 * self::lobe($lambda, 599.8, 37.9, 31.0)
            + 0.362 * self::lobe($lambda, 442.0, 16.0, 26.7)
            - 0.065 * self::lobe($lambda, 501.1, 20.4, 26.2);
    }

    private static function yBar(float $lambda): float
    {
        return 0.821 * self::lobe($lambda, 568.8, 46.9, 40.5)
            + 0.286 * self::lobe($lambda, 530.9, 16.3, 31.1);
    }

    private static function zBar(float $lambda): float
    {
        return 1.217 * self::lobe($lambda, 437.0, 11.8, 36.0)
            + 0.681 * self::lobe($lambda, 459.0, 26.0, 13.8);
    }
}
