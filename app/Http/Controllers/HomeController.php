<?php

namespace App\Http\Controllers;

use App\Enums\HabitableZoneStatus;
use App\Enums\ImportRunStatus;
use App\Enums\PlanetClass;
use App\Http\Presenters\ExoplanetPresenter;
use App\Models\Exoplanet;
use App\Models\ImportRun;
use App\Models\PlanetarySystem;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Well-known planets shown on the home page, in this order, when present.
     */
    public const FEATURED = [
        'TRAPPIST-1 e',
        'Proxima Cen b',
        '51 Peg b',
        'Kepler-22 b',
        'K2-18 b',
        'HD 209458 b',
    ];

    public function __invoke(ExoplanetPresenter $presenter): Response
    {
        $withDistance = fn (): Builder => Exoplanet::query()
            ->join('planetary_systems', 'planetary_systems.id', '=', 'exoplanets.planetary_system_id')
            ->select('exoplanets.*', 'planetary_systems.distance_pc')
            ->with('star:id,name,effective_temperature_k');

        $featured = $withDistance()
            ->whereIn('exoplanets.name', self::FEATURED)
            ->get()
            ->sortBy(fn (Exoplanet $planet) => array_search($planet->name, self::FEATURED, true))
            ->values();

        $recent = $withDistance()
            ->whereNotNull('exoplanets.discovery_publication_month')
            ->orderByDesc('exoplanets.discovery_publication_month')
            ->orderBy('exoplanets.name')
            ->limit(6)
            ->get();

        $lastSync = ImportRun::query()
            ->where('status', ImportRunStatus::Succeeded)
            ->latest('finished_at')
            ->value('finished_at');

        return Inertia::render('Home', [
            'stats' => [
                'planets' => Exoplanet::query()->count(),
                'systems' => PlanetarySystem::query()->count(),
                'rocky' => Exoplanet::query()->where('planet_class', PlanetClass::Rocky)->count(),
                'habitableZone' => Exoplanet::query()->where('habitable_zone_status', HabitableZoneStatus::Conservative)->count(),
                'latestYear' => Exoplanet::query()->max('discovery_year'),
                'lastSync' => $lastSync?->toIso8601String(),
            ],
            'featured' => $featured->map($presenter->summary(...))->all(),
            'recent' => $recent->map($presenter->summary(...))->all(),
        ]);
    }
}
