<?php

namespace App\Services\Import;

use App\Models\Exoplanet;
use App\Models\PlanetarySystem;
use App\Models\Star;
use App\Services\Nasa\ExoplanetArchiveClient;
use App\Services\Nasa\ExoplanetArchiveException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Imports NASA `pscomppars` into planetary systems, stars and exoplanets.
 *
 * Rows are upserted by natural key (host name, planet name), so running the
 * import again updates rows instead of duplicating them. Invalid rows are
 * skipped and logged. Planets missing from the archive are left untouched.
 *
 * @see docs/database.md (Import Rules)
 */
class ExoplanetCatalogImporter
{
    private const CHUNK_SIZE = 500;

    public function __construct(
        private readonly ExoplanetArchiveClient $client,
        private readonly PscompparsRowMapper $mapper,
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * Download `pscomppars` and import it.
     *
     * @throws ExoplanetArchiveException
     */
    public function import(?Carbon $syncedAt = null): ImportResult
    {
        return $this->importRows($this->client->query(PscompparsQuery::adql()), $syncedAt ?? Carbon::now());
    }

    /**
     * @param  iterable<array<string, string|null>>  $rows
     */
    public function importRows(iterable $rows, Carbon $syncedAt): ImportResult
    {
        [$hosts, $skipped, $rowsRead] = $this->mapRows($rows);

        $systems = [];
        $stars = [];
        $planets = [];

        foreach ($hosts as $host => $mapped) {
            // Sorting by planet name makes the per-host resolution deterministic.
            usort($mapped, static fn (array $a, array $b): int => strcmp($a['planet']['name'], $b['planet']['name']));

            $systems[] = ['name' => $host, ...self::resolve(array_column($mapped, 'system')), 'last_synced_at' => $syncedAt];
            $stars[$host] = ['name' => $host, ...self::resolve(array_column($mapped, 'star')), 'last_synced_at' => $syncedAt];

            foreach ($mapped as $entry) {
                $planets[] = [...$entry['planet'], 'host' => $host, 'last_synced_at' => $syncedAt];
            }
        }

        $planetsCreated = $this->db->transaction(function () use ($systems, $stars, $planets): int {
            $systemIds = $this->upsert(PlanetarySystem::class, $systems);

            foreach ($stars as $host => $star) {
                $stars[$host]['planetary_system_id'] = $systemIds[$host];
            }

            $starIds = $this->upsert(Star::class, array_values($stars));

            $existingPlanets = $this->countExisting(Exoplanet::class, array_column($planets, 'name'));

            $this->upsert(Exoplanet::class, array_map(static function (array $planet) use ($systemIds, $starIds): array {
                $host = $planet['host'];
                unset($planet['host']);

                return [...$planet, 'planetary_system_id' => $systemIds[$host], 'star_id' => $starIds[$host]];
            }, $planets), returnIds: false);

            return count($planets) - $existingPlanets;
        });

        return new ImportResult(
            rowsRead: $rowsRead,
            systems: count($systems),
            stars: count($stars),
            planets: count($planets),
            planetsCreated: $planetsCreated,
            skipped: $skipped,
        );
    }

    /**
     * @param  iterable<array<string, string|null>>  $rows
     * @return array{0: array<string, list<array{planet: array<string, mixed>, system: array<string, mixed>, star: array<string, mixed>}>>, 1: list<array{row: int, planet: string|null, reason: string}>, 2: int}
     */
    private function mapRows(iterable $rows): array
    {
        $hosts = [];
        $seen = [];
        $skipped = [];
        $number = 0;

        foreach ($rows as $row) {
            $number++;

            try {
                $mapped = $this->mapper->map($row);

                if (isset($seen[$mapped['planet']['name']])) {
                    throw new InvalidRowException('duplicate pl_name');
                }
            } catch (InvalidRowException $exception) {
                $skip = ['row' => $number, 'planet' => $row['pl_name'] ?? null, 'reason' => $exception->getMessage()];
                $skipped[] = $skip;
                Log::warning('Skipped NASA pscomppars row', $skip);

                continue;
            }

            $seen[$mapped['planet']['name']] = true;
            $hosts[$mapped['host']][] = $mapped;
        }

        ksort($hosts, SORT_STRING);

        return [$hosts, $skipped, $number];
    }

    /**
     * For each column, the most frequent non-null value among a host's
     * planets. Ties go to the value of the first planet by name, because
     * the entries are sorted by planet name.
     *
     * @param  list<array<string, mixed>>  $entries
     * @return array<string, mixed>
     */
    private static function resolve(array $entries): array
    {
        $resolved = [];

        foreach (array_keys($entries[0]) as $column) {
            $counts = [];
            $values = [];

            foreach ($entries as $entry) {
                if ($entry[$column] === null) {
                    continue;
                }

                $key = var_export($entry[$column], true);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
                $values[$key] ??= $entry[$column];
            }

            // array_keys keeps first-seen order, so the first key with the
            // highest count belongs to the alphabetically first planet.
            $resolved[$column] = $counts === [] ? null : $values[array_search(max($counts), $counts, true)];
        }

        return $resolved;
    }

    /**
     * Insert or update rows by name and return the ids keyed by name.
     *
     * @param  class-string<PlanetarySystem|Star|Exoplanet>  $model
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function upsert(string $model, array $rows, bool $returnIds = true): array
    {
        if ($rows === []) {
            return [];
        }

        $update = array_values(array_diff(array_keys($rows[0]), ['name']));

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            $model::query()->upsert($chunk, ['name'], $update);
        }

        if (! $returnIds) {
            return [];
        }

        $ids = [];

        foreach (array_chunk(array_column($rows, 'name'), self::CHUNK_SIZE) as $names) {
            $ids += $model::query()->whereIn('name', $names)->pluck('id', 'name')->all();
        }

        return $ids;
    }

    /**
     * @param  class-string<Exoplanet>  $model
     * @param  list<string>  $names
     */
    private function countExisting(string $model, array $names): int
    {
        $count = 0;

        foreach (array_chunk($names, self::CHUNK_SIZE) as $chunk) {
            $count += $model::query()->whereIn('name', $chunk)->count();
        }

        return $count;
    }
}
