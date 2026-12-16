<?php

namespace App\Services\Import;

/**
 * The ADQL query that downloads the mapped columns of NASA `pscomppars`.
 *
 * The two reference columns are reduced to 0/1 flags in the query, because
 * the full HTML links would make the download about 65% larger.
 *
 * @see docs/database.md (Field Mapping, Import Rules)
 */
final class PscompparsQuery
{
    /**
     * @var list<string>
     */
    public const COLUMNS = [
        // Planetary system
        'hostname', 'sy_dist', 'ra', 'dec', 'sy_snum', 'sy_pnum',
        // Star
        'hd_name', 'hip_name', 'tic_id', 'gaia_dr3_id', 'st_spectype', 'st_teff', 'st_rad', 'st_mass',
        'st_met', 'st_metratio', 'st_lum', 'st_logg', 'st_age',
        // Planet
        'pl_name', 'pl_letter', 'pl_rade', 'pl_radelim', 'pl_bmasse', 'pl_bmassprov', 'pl_bmasselim',
        'pl_dens', 'pl_eqt', 'pl_insol', 'pl_orbper', 'pl_orbsmax', 'pl_orbeccen', 'pl_orbincl',
        'discoverymethod', 'disc_year', 'disc_facility', 'disc_pubdate',
        'tran_flag', 'rv_flag', 'ima_flag', 'ast_flag', 'pl_controv_flag',
    ];

    /**
     * Columns computed in the query from the reference links.
     *
     * @var array<string, string>
     */
    public const CALCULATED_FLAGS = [
        'pl_rade_calculated' => 'pl_rade_reflink',
        'pl_eqt_calculated' => 'pl_eqt_reflink',
    ];

    public static function adql(): string
    {
        $flags = array_map(
            static fn (string $alias, string $reflink): string => "case when {$reflink} like '%CALCULATED_VALUE%' then 1 else 0 end as {$alias}",
            array_keys(self::CALCULATED_FLAGS),
            self::CALCULATED_FLAGS,
        );

        return 'select '.implode(', ', [...self::COLUMNS, ...$flags]).' from pscomppars';
    }
}
