<?php

namespace App\Services\Catalog;

use App\Enums\HabitableZoneStatus;
use App\Enums\PlanetClass;
use App\Enums\TemperatureBand;

/**
 * Validated catalogue search criteria. Every filter is optional.
 */
final readonly class ExoplanetFilters
{
    /**
     * @param  list<PlanetClass>  $classes
     * @param  list<TemperatureBand>  $bands
     * @param  list<HabitableZoneStatus>  $habitableZone
     * @param  list<string>  $methods
     */
    public function __construct(
        public ?string $query = null,
        public array $classes = [],
        public array $bands = [],
        public array $habitableZone = [],
        public array $methods = [],
        public ?int $yearMin = null,
        public ?int $yearMax = null,
        public ?float $radiusMin = null,
        public ?float $radiusMax = null,
        public ?float $massMin = null,
        public ?float $massMax = null,
        public ?float $distanceMax = null,
        public ExoplanetSort $sort = ExoplanetSort::Name,
        public bool $descending = false,
    ) {}

    /**
     * @param  array<string, mixed>  $input  Validated by ExoplanetSearchRequest.
     */
    public static function fromArray(array $input): self
    {
        $float = static fn (string $key): ?float => isset($input[$key]) ? (float) $input[$key] : null;
        $int = static fn (string $key): ?int => isset($input[$key]) ? (int) $input[$key] : null;
        $query = isset($input['q']) ? trim((string) $input['q']) : null;

        return new self(
            query: $query === '' ? null : $query,
            classes: array_map(PlanetClass::from(...), array_values($input['class'] ?? [])),
            bands: array_map(TemperatureBand::from(...), array_values($input['band'] ?? [])),
            habitableZone: array_map(HabitableZoneStatus::from(...), array_values($input['hz'] ?? [])),
            methods: array_values($input['method'] ?? []),
            yearMin: $int('year_min'),
            yearMax: $int('year_max'),
            radiusMin: $float('radius_min'),
            radiusMax: $float('radius_max'),
            massMin: $float('mass_min'),
            massMax: $float('mass_max'),
            distanceMax: $float('distance_max'),
            sort: ExoplanetSort::tryFrom($input['sort'] ?? '') ?? ExoplanetSort::Name,
            descending: ($input['dir'] ?? 'asc') === 'desc',
        );
    }
}
