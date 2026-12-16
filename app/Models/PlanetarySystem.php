<?php

namespace App\Models;

use Database\Factories\PlanetarySystemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A planetary system. In the MVP, one system per NASA host star.
 *
 * @see docs/database.md
 */
#[Fillable([
    'name',
    'distance_pc',
    'right_ascension_deg',
    'declination_deg',
    'star_count',
    'planet_count',
    'last_synced_at',
])]
class PlanetarySystem extends Model
{
    /** @use HasFactory<PlanetarySystemFactory> */
    use HasFactory;

    /**
     * @return HasMany<Star, $this>
     */
    public function stars(): HasMany
    {
        return $this->hasMany(Star::class);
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
            'distance_pc' => 'float',
            'right_ascension_deg' => 'float',
            'declination_deg' => 'float',
            'star_count' => 'integer',
            'planet_count' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }
}
