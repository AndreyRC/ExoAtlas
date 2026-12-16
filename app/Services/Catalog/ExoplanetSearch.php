<?php

namespace App\Services\Catalog;

use App\Models\Exoplanet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Searches, filters, sorts and paginates the exoplanet catalogue.
 */
class ExoplanetSearch
{
    public const PER_PAGE = 25;

    /**
     * @return LengthAwarePaginator<int, Exoplanet>
     */
    public function paginate(ExoplanetFilters $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with('star:id,name,effective_temperature_k')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Builder<Exoplanet>
     */
    public function query(ExoplanetFilters $filters): Builder
    {
        $query = Exoplanet::query()
            ->join('planetary_systems', 'planetary_systems.id', '=', 'exoplanets.planetary_system_id')
            ->select('exoplanets.*', 'planetary_systems.distance_pc');

        if ($filters->query !== null) {
            $query->whereLike('exoplanets.name', '%'.self::escapeLike($filters->query).'%');
        }

        $this->whereIn($query, 'exoplanets.planet_class', $filters->classes);
        $this->whereIn($query, 'exoplanets.temperature_band', $filters->bands);
        $this->whereIn($query, 'exoplanets.habitable_zone_status', $filters->habitableZone);
        $this->whereIn($query, 'exoplanets.discovery_method', $filters->methods);

        $this->whereBetween($query, 'exoplanets.discovery_year', $filters->yearMin, $filters->yearMax);
        $this->whereBetween($query, 'exoplanets.radius_earth', $filters->radiusMin, $filters->radiusMax);
        $this->whereBetween($query, 'exoplanets.mass_earth', $filters->massMin, $filters->massMax);
        $this->whereBetween($query, 'planetary_systems.distance_pc', null, $filters->distanceMax);

        $direction = $filters->descending ? 'desc' : 'asc';

        return $query
            ->orderByRaw($filters->sort->column().' '.$direction.' nulls last')
            ->orderBy('exoplanets.name')
            ->orderBy('exoplanets.id');
    }

    /**
     * Options for the catalogue's filter controls.
     *
     * @return array{methods: list<string>, years: array{min: int|null, max: int|null}}
     */
    public function options(): array
    {
        return [
            'methods' => Exoplanet::query()
                ->whereNotNull('discovery_method')
                ->groupBy('discovery_method')
                ->orderByRaw('count(*) desc')
                ->pluck('discovery_method')
                ->all(),
            'years' => [
                'min' => Exoplanet::query()->min('discovery_year'),
                'max' => Exoplanet::query()->max('discovery_year'),
            ],
        ];
    }

    /**
     * @param  Builder<Exoplanet>  $query
     * @param  list<\BackedEnum|string>  $values
     */
    private function whereIn(Builder $query, string $column, array $values): void
    {
        if ($values !== []) {
            $query->whereIn($column, array_map(static fn ($value) => $value instanceof \BackedEnum ? $value->value : $value, $values));
        }
    }

    /**
     * @param  Builder<Exoplanet>  $query
     */
    private function whereBetween(Builder $query, string $column, int|float|null $min, int|float|null $max): void
    {
        if ($min !== null) {
            $query->where($column, '>=', $min);
        }

        if ($max !== null) {
            $query->where($column, '<=', $max);
        }
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
