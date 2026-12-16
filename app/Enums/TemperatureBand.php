<?php

namespace App\Enums;

/**
 * Illustrative band of equilibrium temperature.
 *
 * @see docs/science.md (Temperature Band)
 */
enum TemperatureBand: string
{
    case Icy = 'icy';
    case Temperate = 'temperate';
    case Warm = 'warm';
    case Hot = 'hot';
    case UltraHot = 'ultra_hot';

    public static function fromEquilibriumTemperature(float $kelvin): self
    {
        return match (true) {
            $kelvin < 200 => self::Icy,
            $kelvin < 320 => self::Temperate,
            $kelvin < 600 => self::Warm,
            $kelvin < 2000 => self::Hot,
            default => self::UltraHot,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Icy => 'Icy',
            self::Temperate => 'Temperate',
            self::Warm => 'Warm',
            self::Hot => 'Hot',
            self::UltraHot => 'Ultra-hot',
        };
    }
}
