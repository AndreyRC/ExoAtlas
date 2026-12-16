<?php

namespace App\Http\Controllers;

use App\Http\Presenters\ExoplanetPresenter;
use App\Models\Exoplanet;
use App\Models\Star;
use App\Services\Science\HabitableZoneCalculator;
use Inertia\Inertia;
use Inertia\Response;

class StarController extends Controller
{
    public function show(Star $star, ExoplanetPresenter $presenter, HabitableZoneCalculator $habitableZone): Response
    {
        $star->load(['planetarySystem', 'exoplanets.star', 'exoplanets.planetarySystem']);
        $system = $star->planetarySystem;
        $zone = $habitableZone->forStar($star->effective_temperature_k, $star->luminosity_log_solar);

        $planets = $star->exoplanets
            ->sortBy(fn (Exoplanet $planet) => [$planet->semi_major_axis_au ?? INF, $planet->name])
            ->values();

        return Inertia::render('stars/Show', [
            'star' => [
                ...$presenter->star($star),
                'last_synced_at' => $star->last_synced_at?->toIso8601String(),
                'source_url' => 'https://exoplanetarchive.ipac.caltech.edu/overview/'.rawurlencode($star->name),
            ],
            'system' => [
                'name' => $system->name,
                'distance' => ExoplanetPresenter::measurement($system->distance_pc, 'pc'),
                'right_ascension_deg' => $system->right_ascension_deg,
                'declination_deg' => $system->declination_deg,
                'star_count' => $system->star_count,
                'planet_count' => $system->planet_count,
            ],
            'habitableZone' => $zone?->toArray(),
            'habitableZoneApplies' => $habitableZone->appliesTo($star->effective_temperature_k),
            'planets' => $planets->map(fn (Exoplanet $planet): array => [
                ...$presenter->summary($planet),
                'semi_major_axis' => ExoplanetPresenter::measurement($planet->semi_major_axis_au, 'AU'),
                'eccentricity' => $planet->eccentricity,
                'orbital_period_days' => $planet->orbital_period_days,
            ])->all(),
        ]);
    }
}
