<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanetarySystem extends Model
{
    protected $fillable = [
        'name',
        'hd_id',
        'hip_id',
        'tic_id',
        'gaia_dr3_id',
        'distance_pc',
        'right_ascension',
        'declination',
        'star_count',
        'planet_count',
    ];

    protected function casts(): array
    {
        return [
            'distance_pc' => 'decimal:6',
            'right_ascension' => 'decimal:6',
            'declination' => 'decimal:6',
            'star_count' => 'integer',
            'planet_count' => 'integer',
        ];
    }

    public function stars(): HasMany
    {
        return $this->hasMany(Star::class);
    }

    public function exoplanets(): HasMany
    {
        return $this->hasMany(Exoplanet::class);
    }
}
