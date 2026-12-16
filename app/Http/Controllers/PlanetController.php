<?php

namespace App\Http\Controllers;

use App\Enums\HabitableZoneStatus;
use App\Enums\PlanetClass;
use App\Enums\TemperatureBand;
use App\Http\Presenters\ExoplanetPresenter;
use App\Http\Requests\ExoplanetSearchRequest;
use App\Models\Exoplanet;
use App\Services\Catalog\ExoplanetSearch;
use App\Services\Catalog\ExoplanetSort;
use Inertia\Inertia;
use Inertia\Response;

class PlanetController extends Controller
{
    public function index(ExoplanetSearchRequest $request, ExoplanetSearch $search, ExoplanetPresenter $presenter): Response
    {
        $planets = $search->paginate($request->filters())->through($presenter->summary(...));

        return Inertia::render('planets/Index', [
            'planets' => $planets,
            'filters' => $request->normalizedInput(),
            'options' => [
                'classes' => self::labelled(PlanetClass::cases()),
                'bands' => self::labelled(TemperatureBand::cases()),
                'habitableZone' => self::labelled(HabitableZoneStatus::cases()),
                'sorts' => self::labelled(ExoplanetSort::cases()),
                ...$search->options(),
            ],
        ]);
    }

    public function show(Exoplanet $exoplanet, ExoplanetPresenter $presenter): Response
    {
        $exoplanet->load(['star', 'planetarySystem.exoplanets']);

        return Inertia::render('planets/Show', [
            'planet' => $presenter->details($exoplanet),
        ]);
    }

    /**
     * @param  list<PlanetClass|TemperatureBand|HabitableZoneStatus|ExoplanetSort>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function labelled(array $cases): array
    {
        return array_map(static fn ($case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
