<?php

namespace App\Http\Presenters;

use App\Enums\MassKind;
use App\Enums\PlanetClassBasis;
use App\Models\Exoplanet;
use App\Services\Science\StarColour;
use BackedEnum;

/**
 * Turns exoplanets into page props. Caveats (estimates, minimum masses,
 * limits) are decided here so every page labels them the same way.
 *
 * Shapes match resources/js/types/catalog.ts.
 */
class ExoplanetPresenter
{
    public function __construct(private readonly StarColour $starColour) {}

    /**
     * A row of the catalogue.
     *
     * @return array<string, mixed>
     */
    public function summary(Exoplanet $planet): array
    {
        return [
            'name' => $planet->name,
            'url' => self::url($planet->name),
            'host' => $planet->star === null ? null : [
                'name' => $planet->star->name,
                'colour' => $this->starColour->hex($planet->star->effective_temperature_k),
            ],
            'planet_class' => $this->planetClass($planet),
            'temperature_band' => self::derived($planet->temperature_band, $planet->temperature_band_is_estimate),
            'habitable_zone' => self::derived($planet->habitable_zone_status, $planet->habitable_zone_status_is_estimate),
            'radius' => $this->radius($planet),
            'mass' => $this->mass($planet),
            'temperature' => self::measurement($planet->equilibrium_temperature_k, 'K', $planet->equilibrium_temperature_is_calculated),
            'orbital_period' => self::measurement($planet->orbital_period_days, 'days'),
            'distance' => self::measurement(isset($planet->distance_pc) ? (float) $planet->distance_pc : null, 'pc'),
            'discovery_year' => $planet->discovery_year,
            'discovery_method' => $planet->discovery_method,
        ];
    }

    public static function url(string $name): string
    {
        return '/planets/'.rawurlencode($name);
    }

    /**
     * @return array{value: string, label: string, estimate: bool, atLeast: bool}|null
     */
    public function planetClass(Exoplanet $planet): ?array
    {
        $derived = self::derived($planet->planet_class, $planet->planet_class_is_estimate);

        return $derived === null ? null : [
            ...$derived,
            'atLeast' => $planet->planet_class_basis === PlanetClassBasis::MinimumMass,
        ];
    }

    /**
     * @return array{value: float|null, unit: string, estimate: bool, bound: string|null, note: string|null}
     */
    public function radius(Exoplanet $planet): array
    {
        return self::measurement($planet->radius_earth, 'R⊕', $planet->radius_is_calculated, self::bound($planet->radius_limit));
    }

    /**
     * @return array{value: float|null, unit: string, estimate: bool, bound: string|null, note: string|null}
     */
    public function mass(Exoplanet $planet): array
    {
        $bound = self::bound($planet->mass_limit);
        $note = null;

        if ($planet->mass_kind === MassKind::MinimumMass) {
            $bound ??= 'min';
            $note = 'minimum mass';
        }

        return self::measurement(
            $planet->mass_earth,
            'M⊕',
            $planet->mass_kind === MassKind::CalculatedFromRadius,
            $bound,
            $note,
        );
    }

    /**
     * @return array{value: float|null, unit: string, estimate: bool, bound: string|null, note: string|null}
     */
    public static function measurement(?float $value, string $unit, bool $estimate = false, ?string $bound = null, ?string $note = null): array
    {
        return [
            'value' => $value,
            'unit' => $unit,
            'estimate' => $value !== null && $estimate,
            'bound' => $value === null ? null : $bound,
            'note' => $value === null ? null : $note,
        ];
    }

    /**
     * @return array{value: string, label: string, estimate: bool}|null
     */
    public static function derived(?BackedEnum $value, bool $estimate = false): ?array
    {
        if ($value === null) {
            return null;
        }

        return [
            'value' => (string) $value->value,
            'label' => method_exists($value, 'label') ? $value->label() : (string) $value->value,
            'estimate' => $estimate,
        ];
    }

    /**
     * NASA limit flag: -1 lower limit (value is a minimum), 1 upper limit.
     */
    private static function bound(?int $limit): ?string
    {
        return match ($limit) {
            -1 => 'min',
            1 => 'max',
            default => null,
        };
    }
}
