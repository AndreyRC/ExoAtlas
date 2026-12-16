<?php

namespace App\Enums;

/**
 * Where a planet orbits relative to its star's habitable zone. Describes the
 * orbit, not whether the planet is habitable.
 *
 * @see docs/science.md (Habitable Zone)
 */
enum HabitableZoneStatus: string
{
    case Conservative = 'conservative';
    case Optimistic = 'optimistic';
    case TooHot = 'too_hot';
    case TooCold = 'too_cold';

    public function label(): string
    {
        return match ($this) {
            self::Conservative => 'In the habitable zone',
            self::Optimistic => 'In the optimistic habitable zone',
            self::TooHot => 'Inside the habitable zone (too hot)',
            self::TooCold => 'Beyond the habitable zone (too cold)',
        };
    }
}
