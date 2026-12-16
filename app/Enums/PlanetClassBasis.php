<?php

namespace App\Enums;

/**
 * Which value a planet class was derived from.
 */
enum PlanetClassBasis: string
{
    case Radius = 'radius';
    case Mass = 'mass';
    /** The true mass is at least this value, so the class is a lower bound. */
    case MinimumMass = 'minimum_mass';
}
