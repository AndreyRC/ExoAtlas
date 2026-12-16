<?php

namespace App\Services\Import;

use App\Enums\MassKind;

/**
 * Validates one `pscomppars` row and converts it to typed domain values.
 *
 * Missing values stay null; nothing is estimated or defaulted.
 *
 * @see docs/database.md (Field Mapping)
 */
final class PscompparsRowMapper
{
    /**
     * Host-level columns: the same for every planet of a host in principle,
     * but they can disagree, so the importer resolves them per host.
     *
     * @var array<string, array{0: string, 1: string}> domain column => [NASA column, type]
     */
    public const SYSTEM_COLUMNS = [
        'distance_pc' => ['sy_dist', 'float'],
        'right_ascension_deg' => ['ra', 'float'],
        'declination_deg' => ['dec', 'float'],
        'star_count' => ['sy_snum', 'int'],
        'planet_count' => ['sy_pnum', 'int'],
    ];

    /**
     * @var array<string, array{0: string, 1: string}>
     */
    public const STAR_COLUMNS = [
        'hd_name' => ['hd_name', 'string'],
        'hip_name' => ['hip_name', 'string'],
        'tic_id' => ['tic_id', 'string'],
        'gaia_dr3_id' => ['gaia_dr3_id', 'string'],
        'spectral_type' => ['st_spectype', 'string'],
        'effective_temperature_k' => ['st_teff', 'float'],
        'radius_solar' => ['st_rad', 'float'],
        'mass_solar' => ['st_mass', 'float'],
        'metallicity_dex' => ['st_met', 'float'],
        'metallicity_ratio' => ['st_metratio', 'string'],
        'luminosity_log_solar' => ['st_lum', 'float'],
        'surface_gravity_log_cgs' => ['st_logg', 'float'],
        'age_gyr' => ['st_age', 'float'],
    ];

    /**
     * Planet columns with a direct conversion. `mass_kind` and
     * `discovery_publication_month` are handled separately.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PLANET_COLUMNS = [
        'letter' => ['pl_letter', 'string'],
        'radius_earth' => ['pl_rade', 'float'],
        'radius_is_calculated' => ['pl_rade_calculated', 'bool'],
        'radius_limit' => ['pl_radelim', 'limit'],
        'mass_earth' => ['pl_bmasse', 'float'],
        'mass_limit' => ['pl_bmasselim', 'limit'],
        'density_g_cm3' => ['pl_dens', 'float'],
        'equilibrium_temperature_k' => ['pl_eqt', 'float'],
        'equilibrium_temperature_is_calculated' => ['pl_eqt_calculated', 'bool'],
        'insolation_flux_earth' => ['pl_insol', 'float'],
        'orbital_period_days' => ['pl_orbper', 'float'],
        'semi_major_axis_au' => ['pl_orbsmax', 'float'],
        'eccentricity' => ['pl_orbeccen', 'float'],
        'inclination_deg' => ['pl_orbincl', 'float'],
        'discovery_method' => ['discoverymethod', 'string'],
        'discovery_year' => ['disc_year', 'int'],
        'discovery_facility' => ['disc_facility', 'string'],
        'transit_detected' => ['tran_flag', 'bool'],
        'radial_velocity_detected' => ['rv_flag', 'bool'],
        'imaging_detected' => ['ima_flag', 'bool'],
        'astrometry_detected' => ['ast_flag', 'bool'],
        'is_controversial' => ['pl_controv_flag', 'bool'],
    ];

    /**
     * @param  array<string, string|null>  $row
     * @return array{host: string, planet: array<string, mixed>, system: array<string, mixed>, star: array<string, mixed>}
     *
     * @throws InvalidRowException
     */
    public function map(array $row): array
    {
        $name = self::text($row['pl_name'] ?? null);
        $host = self::text($row['hostname'] ?? null);

        if ($name === null) {
            throw new InvalidRowException('missing pl_name');
        }

        if ($host === null) {
            throw new InvalidRowException('missing hostname');
        }

        $planet = ['name' => $name, ...$this->convert($row, self::PLANET_COLUMNS)];
        $planet['mass_kind'] = $this->massKind($row, $planet['mass_earth']);
        $planet['discovery_publication_month'] = $this->publicationMonth($row['disc_pubdate'] ?? null);

        return [
            'host' => $host,
            'planet' => $planet,
            'system' => $this->convert($row, self::SYSTEM_COLUMNS),
            'star' => $this->convert($row, self::STAR_COLUMNS),
        ];
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  array<string, array{0: string, 1: string}>  $columns
     * @return array<string, mixed>
     */
    private function convert(array $row, array $columns): array
    {
        $values = [];

        foreach ($columns as $column => [$source, $type]) {
            if (! array_key_exists($source, $row)) {
                throw new InvalidRowException("column {$source} is missing from the response");
            }

            $values[$column] = $this->value($source, self::text($row[$source]), $type);
        }

        return $values;
    }

    private function value(string $source, ?string $value, string $type): string|int|float|bool|null
    {
        if ($value === null) {
            // A missing flag means the condition was not reported, which NASA encodes as 0.
            return $type === 'bool' ? false : null;
        }

        return match ($type) {
            'string' => $value,
            'float' => is_numeric($value)
                ? (float) $value
                : throw new InvalidRowException("{$source} is not a number: {$value}"),
            'int' => preg_match('/^-?\d+$/', $value) === 1
                ? (int) $value
                : throw new InvalidRowException("{$source} is not an integer: {$value}"),
            'limit' => in_array($value, ['-1', '0', '1'], true)
                ? (int) $value
                : throw new InvalidRowException("{$source} is not a limit flag: {$value}"),
            'bool' => match ($value) {
                '0' => false,
                '1' => true,
                default => throw new InvalidRowException("{$source} is not a 0/1 flag: {$value}"),
            },
        };
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function massKind(array $row, ?float $mass): ?string
    {
        $provenance = self::text($row['pl_bmassprov'] ?? null);

        if ($provenance === null) {
            if ($mass !== null) {
                throw new InvalidRowException('pl_bmasse has no pl_bmassprov');
            }

            return null;
        }

        return MassKind::fromNasaProvenance($provenance)?->value
            ?? throw new InvalidRowException("unknown pl_bmassprov: {$provenance}");
    }

    private function publicationMonth(?string $value): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        if (preg_match('/^(\d{4}-\d{2})(-\d{2})?$/', $value, $matches) !== 1) {
            throw new InvalidRowException("disc_pubdate is not a YYYY-MM date: {$value}");
        }

        return $matches[1];
    }

    private static function text(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
