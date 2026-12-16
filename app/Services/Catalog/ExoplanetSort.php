<?php

namespace App\Services\Catalog;

/**
 * Sortable catalogue columns. Planets without the value always come last.
 */
enum ExoplanetSort: string
{
    case Name = 'name';
    case DiscoveryYear = 'discovery_year';
    case Radius = 'radius';
    case Mass = 'mass';
    case Temperature = 'temperature';
    case OrbitalPeriod = 'period';
    case Distance = 'distance';

    public function column(): string
    {
        return match ($this) {
            self::Name => 'exoplanets.name',
            self::DiscoveryYear => 'exoplanets.discovery_year',
            self::Radius => 'exoplanets.radius_earth',
            self::Mass => 'exoplanets.mass_earth',
            self::Temperature => 'exoplanets.equilibrium_temperature_k',
            self::OrbitalPeriod => 'exoplanets.orbital_period_days',
            self::Distance => 'planetary_systems.distance_pc',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Name => 'Name',
            self::DiscoveryYear => 'Discovery year',
            self::Radius => 'Radius',
            self::Mass => 'Mass',
            self::Temperature => 'Temperature',
            self::OrbitalPeriod => 'Orbital period',
            self::Distance => 'Distance',
        };
    }
}
