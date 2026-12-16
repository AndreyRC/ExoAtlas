<?php

namespace App\Models;

use Database\Factories\StarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A host star. Luminosity and surface gravity are stored as base-10
 * logarithms, as in the NASA archive.
 *
 * @see docs/database.md
 */
#[Fillable([
    'planetary_system_id',
    'name',
    'hd_name',
    'hip_name',
    'tic_id',
    'gaia_dr3_id',
    'spectral_type',
    'effective_temperature_k',
    'radius_solar',
    'mass_solar',
    'metallicity_dex',
    'metallicity_ratio',
    'luminosity_log_solar',
    'surface_gravity_log_cgs',
    'age_gyr',
    'last_synced_at',
])]
class Star extends Model
{
    /** @use HasFactory<StarFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<PlanetarySystem, $this>
     */
    public function planetarySystem(): BelongsTo
    {
        return $this->belongsTo(PlanetarySystem::class);
    }

    /**
     * @return HasMany<Exoplanet, $this>
     */
    public function exoplanets(): HasMany
    {
        return $this->hasMany(Exoplanet::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_temperature_k' => 'float',
            'radius_solar' => 'float',
            'mass_solar' => 'float',
            'metallicity_dex' => 'float',
            'luminosity_log_solar' => 'float',
            'surface_gravity_log_cgs' => 'float',
            'age_gyr' => 'float',
            'last_synced_at' => 'datetime',
        ];
    }
}
