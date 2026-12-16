<?php

namespace App\Http\Presenters;

use App\Enums\MassKind;
use App\Enums\PlanetClassBasis;
use App\Models\Exoplanet;
use App\Models\Star;
use App\Services\Science\HabitableZoneCalculator;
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
    public function __construct(
        private readonly StarColour $starColour,
        private readonly HabitableZoneCalculator $habitableZone,
    ) {}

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
            'distance' => self::measurement(self::distance($planet), 'pc'),
            'discovery_year' => $planet->discovery_year,
            'discovery_method' => $planet->discovery_method,
        ];
    }

    /**
     * Everything the planet page shows.
     *
     * @return array<string, mixed>
     */
    public function details(Exoplanet $planet): array
    {
        $star = $planet->star;
        $system = $planet->planetarySystem;
        $zone = $star === null ? null : $this->habitableZone->forStar($star->effective_temperature_k, $star->luminosity_log_solar);

        return [
            ...$this->summary($planet),
            'letter' => $planet->letter,
            'density' => self::measurement($planet->density_g_cm3, 'g/cm³'),
            'insolation' => self::measurement($planet->insolation_flux_earth, '× Earth'),
            'semi_major_axis' => self::measurement($planet->semi_major_axis_au, 'AU'),
            'eccentricity' => self::measurement($planet->eccentricity, ''),
            'inclination' => self::measurement($planet->inclination_deg, '°'),
            'discovery' => [
                'year' => $planet->discovery_year,
                'method' => $planet->discovery_method,
                'facility' => $planet->discovery_facility,
                'publication_month' => $planet->discovery_publication_month,
                'detections' => array_keys(array_filter([
                    'Transit' => $planet->transit_detected,
                    'Radial velocity' => $planet->radial_velocity_detected,
                    'Imaging' => $planet->imaging_detected,
                    'Astrometry' => $planet->astrometry_detected,
                ])),
            ],
            'is_controversial' => $planet->is_controversial,
            'star' => $star === null ? null : $this->star($star),
            'system' => $system === null ? null : [
                'name' => $system->name,
                'star_count' => $system->star_count,
                'planet_count' => $system->planet_count,
                'right_ascension_deg' => $system->right_ascension_deg,
                'declination_deg' => $system->declination_deg,
            ],
            'habitable_zone_limits' => $zone?->toArray(),
            'siblings' => $system === null ? [] : $system->exoplanets
                ->sortBy(fn (Exoplanet $sibling) => [$sibling->semi_major_axis_au ?? INF, $sibling->name])
                ->values()
                ->map(fn (Exoplanet $sibling): array => [
                    'name' => $sibling->name,
                    'url' => self::url($sibling->name),
                    'current' => $sibling->is($planet),
                    'planet_class' => $this->planetClass($sibling),
                    'temperature_band' => self::derived($sibling->temperature_band),
                    'radius' => $this->radius($sibling),
                    'semi_major_axis' => self::measurement($sibling->semi_major_axis_au, 'AU'),
                    'eccentricity' => $sibling->eccentricity,
                    'orbital_period_days' => $sibling->orbital_period_days,
                ])
                ->all(),
            'source_url' => 'https://exoplanetarchive.ipac.caltech.edu/overview/'.rawurlencode($star?->name ?? $planet->name),
            'last_synced_at' => $planet->last_synced_at?->toIso8601String(),
        ];
    }

    /**
     * Star facts shared by the planet and star pages.
     *
     * @return array<string, mixed>
     */
    public function star(Star $star): array
    {
        return [
            'name' => $star->name,
            'url' => self::starUrl($star->name),
            'colour' => $this->starColour->hex($star->effective_temperature_k),
            'spectral_type' => $star->spectral_type,
            'temperature' => self::measurement($star->effective_temperature_k, 'K'),
            'radius' => self::measurement($star->radius_solar, 'R☉'),
            'mass' => self::measurement($star->mass_solar, 'M☉'),
            'luminosity_log' => $star->luminosity_log_solar,
            'luminosity' => self::measurement($star->luminosity_log_solar === null ? null : 10 ** $star->luminosity_log_solar, 'L☉'),
            'metallicity' => self::measurement($star->metallicity_dex, 'dex', note: $star->metallicity_ratio),
            'surface_gravity_log' => self::measurement($star->surface_gravity_log_cgs, 'log g'),
            'age' => self::measurement($star->age_gyr, 'Gyr'),
            'identifiers' => array_values(array_filter([$star->hd_name, $star->hip_name, $star->tic_id, $star->gaia_dr3_id])),
        ];
    }

    /**
     * The catalogue query selects `distance_pc` from the system; a single
     * planet has its system loaded instead.
     */
    private static function distance(Exoplanet $planet): ?float
    {
        if ($planet->relationLoaded('planetarySystem')) {
            return $planet->planetarySystem?->distance_pc;
        }

        return isset($planet->distance_pc) ? (float) $planet->distance_pc : null;
    }

    public static function starUrl(string $name): string
    {
        return '/stars/'.rawurlencode($name);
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
