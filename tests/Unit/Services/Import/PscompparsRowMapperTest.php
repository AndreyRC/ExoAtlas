<?php

namespace Tests\Unit\Services\Import;

use App\Services\Import\InvalidRowException;
use App\Services\Import\PscompparsQuery;
use App\Services\Import\PscompparsRowMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PscompparsRowMapperTest extends TestCase
{
    /**
     * A row with every queried column empty except the keys.
     *
     * @param  array<string, string|null>  $values
     * @return array<string, string|null>
     */
    private static function row(array $values = []): array
    {
        $columns = [...PscompparsQuery::COLUMNS, ...array_keys(PscompparsQuery::CALCULATED_FLAGS)];

        return [
            ...array_fill_keys($columns, null),
            'pl_name' => 'Test b',
            'hostname' => 'Test',
            ...$values,
        ];
    }

    public function test_the_query_selects_the_44_mapped_columns(): void
    {
        $adql = PscompparsQuery::adql();

        $this->assertCount(44, [...PscompparsQuery::COLUMNS, ...PscompparsQuery::CALCULATED_FLAGS]);
        $this->assertStringStartsWith('select hostname, sy_dist, ', $adql);
        $this->assertStringContainsString(
            "case when pl_rade_reflink like '%CALCULATED_VALUE%' then 1 else 0 end as pl_rade_calculated",
            $adql,
        );
        $this->assertStringEndsWith(' from pscomppars', $adql);
    }

    public function test_missing_values_stay_null_and_missing_flags_are_false(): void
    {
        $mapped = (new PscompparsRowMapper)->map(self::row());

        $this->assertSame('Test', $mapped['host']);
        $this->assertSame('Test b', $mapped['planet']['name']);
        $this->assertNull($mapped['planet']['radius_earth']);
        $this->assertNull($mapped['planet']['mass_earth']);
        $this->assertNull($mapped['planet']['mass_kind']);
        $this->assertNull($mapped['planet']['radius_limit']);
        $this->assertNull($mapped['planet']['discovery_publication_month']);
        $this->assertFalse($mapped['planet']['transit_detected']);
        $this->assertNull($mapped['system']['distance_pc']);
        $this->assertNull($mapped['star']['spectral_type']);
    }

    public function test_it_converts_types(): void
    {
        $mapped = (new PscompparsRowMapper)->map(self::row([
            'pl_rade' => '1.11600000',
            'pl_radelim' => '-1',
            'pl_bmasse' => '3035.1',
            'pl_bmassprov' => 'M-R relationship',
            'pl_rade_calculated' => '1',
            'disc_year' => '2016',
            'disc_pubdate' => '2016-05',
            'tran_flag' => '1',
            'sy_snum' => '2',
            'st_spectype' => ' M8.0 V ',
        ]));

        $this->assertSame(1.116, $mapped['planet']['radius_earth']);
        $this->assertSame(-1, $mapped['planet']['radius_limit']);
        $this->assertSame('calculated_from_radius', $mapped['planet']['mass_kind']);
        $this->assertTrue($mapped['planet']['radius_is_calculated']);
        $this->assertSame(2016, $mapped['planet']['discovery_year']);
        $this->assertSame('2016-05', $mapped['planet']['discovery_publication_month']);
        $this->assertTrue($mapped['planet']['transit_detected']);
        $this->assertSame(2, $mapped['system']['star_count']);
        $this->assertSame('M8.0 V', $mapped['star']['spectral_type']);
    }

    public function test_a_full_publication_date_is_reduced_to_its_month(): void
    {
        $mapped = (new PscompparsRowMapper)->map(self::row(['disc_pubdate' => '2016-05-02']));

        $this->assertSame('2016-05', $mapped['planet']['discovery_publication_month']);
    }

    /**
     * @return array<string, array{array<string, string|null>, string}>
     */
    public static function invalidRows(): array
    {
        return [
            'no planet name' => [['pl_name' => ' '], 'missing pl_name'],
            'no host name' => [['hostname' => null], 'missing hostname'],
            'unknown mass provenance' => [['pl_bmasse' => '1', 'pl_bmassprov' => 'Guess'], 'unknown pl_bmassprov: Guess'],
            'mass without provenance' => [['pl_bmasse' => '1'], 'pl_bmasse has no pl_bmassprov'],
            'text in a number' => [['st_teff' => 'hot'], 'st_teff is not a number: hot'],
            'fraction in an integer' => [['disc_year' => '2016.5'], 'disc_year is not an integer: 2016.5'],
            'unknown limit flag' => [['pl_radelim' => '2'], 'pl_radelim is not a limit flag: 2'],
            'unknown boolean flag' => [['tran_flag' => 'yes'], 'tran_flag is not a 0/1 flag: yes'],
            'bad publication date' => [['disc_pubdate' => 'May 2016'], 'disc_pubdate is not a YYYY-MM date: May 2016'],
        ];
    }

    /**
     * @param  array<string, string|null>  $values
     */
    #[DataProvider('invalidRows')]
    public function test_invalid_values_reject_the_row(array $values, string $reason): void
    {
        $this->expectException(InvalidRowException::class);
        $this->expectExceptionMessage($reason);

        (new PscompparsRowMapper)->map(self::row($values));
    }

    public function test_a_column_missing_from_the_response_rejects_the_row(): void
    {
        $row = self::row();
        unset($row['st_age']);

        $this->expectException(InvalidRowException::class);
        $this->expectExceptionMessage('column st_age is missing from the response');

        (new PscompparsRowMapper)->map($row);
    }
}
