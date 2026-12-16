<?php

namespace App\Services\Science;

use App\Enums\MassKind;
use App\Models\Exoplanet;
use Illuminate\Database\ConnectionInterface;

/**
 * Recomputes the derived columns of every exoplanet from its stored values.
 *
 * Planets with the same results are updated together, so the whole
 * catalogue takes a few dozen UPDATE statements.
 *
 * @see docs/science.md (Where the Values Live)
 */
class DerivedValuesUpdater
{
    public function __construct(
        private readonly PlanetClassifier $classifier,
        private readonly HabitableZoneCalculator $habitableZone,
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * @return int Number of planets processed.
     */
    public function updateAll(): int
    {
        /** @var array<string, array{values: array<string, mixed>, ids: list<int>}> $groups */
        $groups = [];
        $count = 0;

        Exoplanet::query()
            ->toBase()
            ->join('stars', 'stars.id', '=', 'exoplanets.star_id')
            ->select([
                'exoplanets.id', 'radius_earth', 'radius_limit', 'radius_is_calculated',
                'mass_earth', 'mass_kind', 'mass_limit',
                'equilibrium_temperature_k', 'equilibrium_temperature_is_calculated',
                'insolation_flux_earth', 'semi_major_axis_au',
                'stars.effective_temperature_k', 'stars.luminosity_log_solar',
            ])
            ->lazyById(1000, 'exoplanets.id', 'id')
            ->each(function (object $planet) use (&$groups, &$count): void {
                $values = $this->derive($planet);
                $key = serialize($values);
                $groups[$key]['values'] = $values;
                $groups[$key]['ids'][] = $planet->id;
                $count++;
            });

        $this->db->transaction(function () use ($groups): void {
            foreach ($groups as ['values' => $values, 'ids' => $ids]) {
                foreach (array_chunk($ids, 1000) as $chunk) {
                    Exoplanet::query()->whereIn('id', $chunk)->toBase()->update($values);
                }
            }
        });

        return $count;
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function derive(object $planet): array
    {
        $classification = $this->classifier->classify(
            $planet->radius_earth === null ? null : (float) $planet->radius_earth,
            $planet->radius_limit === null ? null : (int) $planet->radius_limit,
            (bool) $planet->radius_is_calculated,
            $planet->mass_earth === null ? null : (float) $planet->mass_earth,
            $planet->mass_kind === null ? null : MassKind::from($planet->mass_kind),
            $planet->mass_limit === null ? null : (int) $planet->mass_limit,
        );

        $temperature = $planet->equilibrium_temperature_k === null ? null : (float) $planet->equilibrium_temperature_k;
        $band = $this->classifier->temperatureBand($temperature);

        $habitableZone = $this->habitableZone->status(
            self::float($planet->insolation_flux_earth),
            self::float($planet->effective_temperature_k),
            self::float($planet->semi_major_axis_au),
            self::float($planet->luminosity_log_solar),
        );

        return [
            'planet_class' => $classification?->class->value,
            'planet_class_basis' => $classification?->basis->value,
            'planet_class_is_estimate' => $classification?->isEstimate ?? false,
            'temperature_band' => $band?->value,
            'temperature_band_is_estimate' => $band !== null && (bool) $planet->equilibrium_temperature_is_calculated,
            'habitable_zone_status' => $habitableZone?->status->value,
            'habitable_zone_status_is_estimate' => $habitableZone?->isEstimate ?? false,
        ];
    }

    private static function float(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
