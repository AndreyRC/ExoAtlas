<?php

namespace App\Services\Catalog;

use App\Http\Presenters\ExoplanetPresenter;
use App\Models\Exoplanet;
use App\Models\Star;

/**
 * Help for a search that found nothing: explains Solar System names and
 * suggests the closest star and planet names ("did you mean").
 *
 * Runs only for empty results, so comparing names in PHP is fast enough
 * (about 11,000 names) and needs no database extension.
 */
class SearchHelp
{
    private const MAX_SUGGESTIONS = 5;

    /**
     * Solar System bodies people search for, which are not exoplanets.
     *
     * @var list<string>
     */
    private const SOLAR_SYSTEM = [
        'sun', 'mercury', 'venus', 'earth', 'moon', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto',
    ];

    public function __construct(private readonly StarNameNormalizer $names = new StarNameNormalizer) {}

    /**
     * @return array{solarSystem: string|null, suggestions: list<array{name: string, url: string, kind: string}>}
     */
    public function for(string $query): array
    {
        return [
            'solarSystem' => $this->solarSystemBody($query),
            'suggestions' => $this->suggestions($query),
        ];
    }

    public function solarSystemBody(string $query): ?string
    {
        $word = strtolower(trim((string) preg_replace('/^(the|planet)\s+/i', '', trim($query))));

        return in_array($word, self::SOLAR_SYSTEM, true) ? ucfirst($word) : null;
    }

    /**
     * Star and planet names within a small edit distance of the query.
     *
     * @return list<array{name: string, url: string, kind: string}>
     */
    public function suggestions(string $query): array
    {
        $variants = array_map(
            strtolower(...),
            array_values(array_unique([...$this->names->variants($query), $this->names->corrected($query)])),
        );
        $queryLength = min(array_map(static fn (string $variant): int => strlen(self::compact($variant)), $variants));

        if ($queryLength < 3) {
            return [];
        }

        $candidates = [];

        foreach (Star::query()->pluck('name') as $name) {
            $candidates[] = ['name' => $name, 'url' => ExoplanetPresenter::starUrl($name), 'kind' => 'star'];
        }

        foreach (Exoplanet::query()->pluck('name') as $name) {
            $candidates[] = ['name' => $name, 'url' => ExoplanetPresenter::url($name), 'kind' => 'planet'];
        }

        $scored = [];

        foreach ($candidates as $candidate) {
            $distance = $this->distance($variants, strtolower($candidate['name']));
            // About one edit per three characters of the shorter name, at least one.
            $shorter = min($queryLength, strlen(self::compact($candidate['name'])));
            $allowed = max(1, (int) floor($shorter * 0.34));

            if ($distance <= $allowed) {
                $scored[] = [$distance, $candidate['kind'] === 'star' ? 0 : 1, $candidate['name'], $candidate];
            }
        }

        sort($scored);

        // A suggested star already leads to its planets, unless a planet is a closer match.
        $stars = [];

        foreach ($scored as [$distance, , $name, $candidate]) {
            if ($candidate['kind'] === 'star') {
                $stars[$name] = $distance;
            }
        }

        $scored = array_filter($scored, static function (array $entry) use ($stars): bool {
            foreach ($stars as $star => $starDistance) {
                if ($entry[3]['kind'] === 'planet' && str_starts_with($entry[3]['name'], $star.' ') && $starDistance <= $entry[0]) {
                    return false;
                }
            }

            return true;
        });

        return array_map(static fn (array $entry): array => $entry[3], array_slice(array_values($scored), 0, self::MAX_SUGGESTIONS));
    }

    private static function compact(string $value): string
    {
        return str_replace([' ', '-'], '', strtolower($value));
    }

    /**
     * Smallest edit distance between any variant and the name, ignoring
     * spaces and hyphens ("kepler22" is close to "Kepler-22").
     *
     * @param  list<string>  $variants
     */
    private function distance(array $variants, string $name): int
    {
        $best = PHP_INT_MAX;

        foreach ($variants as $variant) {
            $best = min($best, levenshtein(substr(self::compact($variant), 0, 255), substr(self::compact($name), 0, 255)));
        }

        return $best;
    }
}
