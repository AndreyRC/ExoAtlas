<?php

namespace App\Models;

use App\Enums\HabitableZoneStatus;
use App\Enums\MassKind;
use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;
use App\Enums\TemperatureBand;
use Database\Factories\ExoplanetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A confirmed exoplanet. Values marked as calculated or as limits must be
 * labelled as such in the interface (see docs/frontend.md).
 *
 * @see docs/database.md
 */
#[Fillable([
    'planetary_system_id',
    'star_id',
    'name',
    'letter',
    'radius_earth',
    'radius_is_calculated',
    'radius_limit',
    'mass_earth',
    'mass_kind',
    'mass_limit',
    'density_g_cm3',
    'equilibrium_temperature_k',
    'equilibrium_temperature_is_calculated',
    'insolation_flux_earth',
    'orbital_period_days',
    'semi_major_axis_au',
    'eccentricity',
    'inclination_deg',
    'discovery_method',
    'discovery_year',
    'discovery_facility',
    'discovery_publication_month',
    'transit_detected',
    'radial_velocity_detected',
    'imaging_detected',
    'astrometry_detected',
    'is_controversial',
    'last_synced_at',
    'planet_class',
    'planet_class_basis',
    'planet_class_is_estimate',
    'temperature_band',
    'temperature_band_is_estimate',
    'habitable_zone_status',
    'habitable_zone_status_is_estimate',
])]
class Exoplanet extends Model
{
    /** @use HasFactory<ExoplanetFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<PlanetarySystem, $this>
     */
    public function planetarySystem(): BelongsTo
    {
        return $this->belongsTo(PlanetarySystem::class);
    }

    /**
     * @return BelongsTo<Star, $this>
     */
    public function star(): BelongsTo
    {
        return $this->belongsTo(Star::class);
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'radius_earth' => 'float',
            'radius_is_calculated' => 'boolean',
            'radius_limit' => 'integer',
            'mass_earth' => 'float',
            'mass_kind' => MassKind::class,
            'mass_limit' => 'integer',
            'density_g_cm3' => 'float',
            'equilibrium_temperature_k' => 'float',
            'equilibrium_temperature_is_calculated' => 'boolean',
            'insolation_flux_earth' => 'float',
            'orbital_period_days' => 'float',
            'semi_major_axis_au' => 'float',
            'eccentricity' => 'float',
            'inclination_deg' => 'float',
            'discovery_year' => 'integer',
            'transit_detected' => 'boolean',
            'radial_velocity_detected' => 'boolean',
            'imaging_detected' => 'boolean',
            'astrometry_detected' => 'boolean',
            'is_controversial' => 'boolean',
            'last_synced_at' => 'datetime',
            'planet_class' => PlanetClass::class,
            'planet_class_basis' => PlanetClassBasis::class,
            'planet_class_is_estimate' => 'boolean',
            'temperature_band' => TemperatureBand::class,
            'temperature_band_is_estimate' => 'boolean',
            'habitable_zone_status' => HabitableZoneStatus::class,
            'habitable_zone_status_is_estimate' => 'boolean',
        ];
    }
}
