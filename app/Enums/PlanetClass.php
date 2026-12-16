<?php

namespace App\Enums;

/**
 * Illustrative size class used to explore and render planets. Not an
 * official taxonomy.
 *
 * @see docs/science.md (Planet Class)
 */
enum PlanetClass: string
{
    case Rocky = 'rocky';
    case SubNeptune = 'sub_neptune';
    case NeptuneLike = 'neptune_like';
    case GasGiant = 'gas_giant';

    /** Upper radius bounds in Earth radii (exclusive). */
    private const RADIUS_BOUNDS = [1.6, 3.5, 6.0];

    /** Upper mass bounds in Earth masses (exclusive). */
    private const MASS_BOUNDS = [2.0, 10.0, 50.0];

    public static function fromRadius(float $radiusEarth): self
    {
        return self::fromBounds($radiusEarth, self::RADIUS_BOUNDS);
    }

    public static function fromMass(float $massEarth): self
    {
        return self::fromBounds($massEarth, self::MASS_BOUNDS);
    }

    public function label(): string
    {
        return match ($this) {
            self::Rocky => 'Rocky',
            self::SubNeptune => 'Sub-Neptune',
            self::NeptuneLike => 'Neptune-like',
            self::GasGiant => 'Gas giant',
        };
    }

    /**
     * @param  array{float, float, float}  $bounds
     */
    private static function fromBounds(float $value, array $bounds): self
    {
        return match (true) {
            $value < $bounds[0] => self::Rocky,
            $value < $bounds[1] => self::SubNeptune,
            $value < $bounds[2] => self::NeptuneLike,
            default => self::GasGiant,
        };
    }
}
