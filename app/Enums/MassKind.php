<?php

namespace App\Enums;

/**
 * How an exoplanet's mass was obtained (NASA `pl_bmassprov`).
 *
 * @see docs/database.md
 */
enum MassKind: string
{
    /** Measured mass. */
    case Mass = 'mass';

    /** Minimum mass (M·sin i): the true mass is at least this value. */
    case MinimumMass = 'minimum_mass';

    /** Mass derived from M·sin i with a known inclination. */
    case MassFromMinimumMass = 'mass_from_minimum_mass';

    /** Estimated by NASA from the radius with a mass-radius relationship. */
    case CalculatedFromRadius = 'calculated_from_radius';

    /**
     * Map a NASA `pl_bmassprov` value. Returns null for values ExoAtlas
     * does not know, so the importer can reject them instead of guessing.
     */
    public static function fromNasaProvenance(string $provenance): ?self
    {
        return match ($provenance) {
            'Mass' => self::Mass,
            'Msini' => self::MinimumMass,
            'Msin(i)/sin(i)' => self::MassFromMinimumMass,
            'M-R relationship' => self::CalculatedFromRadius,
            default => null,
        };
    }

    /**
     * Whether the value is an estimate rather than a measurement.
     */
    public function isEstimate(): bool
    {
        return $this === self::CalculatedFromRadius;
    }
}
