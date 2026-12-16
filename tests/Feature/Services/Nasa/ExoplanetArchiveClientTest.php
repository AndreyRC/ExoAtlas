<?php

namespace Tests\Feature\Services\Nasa;

use App\Services\Nasa\ExoplanetArchiveClient;
use App\Services\Nasa\ExoplanetArchiveException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExoplanetArchiveClientTest extends TestCase
{
    private const URL = 'https://archive.test/TAP/sync';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.nasa_exoplanet_archive.url' => self::URL,
            'services.nasa_exoplanet_archive.retries' => 2,
            'services.nasa_exoplanet_archive.retry_sleep_ms' => 0,
        ]);
    }

    private function client(): ExoplanetArchiveClient
    {
        return $this->app->make(ExoplanetArchiveClient::class);
    }

    public function test_it_sends_the_adql_query_as_csv_request(): void
    {
        Http::fake([self::URL.'*' => Http::response("pl_name\n\"TRAPPIST-1 e\"\n")]);

        $this->client()->query('select pl_name from pscomppars');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && str_starts_with($request->url(), self::URL.'?')
            && $request['query'] === 'select pl_name from pscomppars'
            && $request['format'] === 'csv');
    }

    public function test_it_returns_rows_keyed_by_column_with_empty_values_as_null(): void
    {
        Http::fake([self::URL.'*' => Http::response(implode("\n", [
            'pl_name,hostname,pl_bmasse,disc_facility',
            '"51 Peg b","51 Peg",146.18,"Haute-Provence Observatory"',
            '"TOI-7550 b","TOI-7550",,"Transiting Exoplanet Survey Satellite (TESS)"',
            '"Kepler-1711 b","Kepler-1711",,"Kepler, ""quoted"" name"',
            '"Test b","Test",,"ends with a backslash\"',
            '',
        ]))]);

        $rows = $this->client()->query('select ...');

        $this->assertCount(4, $rows);
        $this->assertSame([
            'pl_name' => '51 Peg b',
            'hostname' => '51 Peg',
            'pl_bmasse' => '146.18',
            'disc_facility' => 'Haute-Provence Observatory',
        ], $rows[0]);
        $this->assertNull($rows[1]['pl_bmasse']);
        $this->assertSame('Kepler, "quoted" name', $rows[2]['disc_facility']);
        // RFC 4180 has no escape character: a backslash is an ordinary character.
        $this->assertSame('ends with a backslash\\', $rows[3]['disc_facility']);
    }

    public function test_a_header_without_rows_returns_an_empty_list(): void
    {
        Http::fake([self::URL.'*' => Http::response("pl_name,hostname\n")]);

        $this->assertSame([], $this->client()->query('select ...'));
    }

    public function test_an_empty_body_is_an_error(): void
    {
        Http::fake([self::URL.'*' => Http::response('')]);

        $this->expectException(ExoplanetArchiveException::class);
        $this->expectExceptionMessage('empty response');

        $this->client()->query('select ...');
    }

    public function test_a_row_with_the_wrong_field_count_is_an_error(): void
    {
        Http::fake([self::URL.'*' => Http::response("pl_name,hostname\n\"51 Peg b\"\n")]);

        $this->expectException(ExoplanetArchiveException::class);
        $this->expectExceptionMessage('line 2 has 1 fields, expected 2');

        $this->client()->query('select ...');
    }

    public function test_a_rejected_query_reports_the_archive_message_without_retrying(): void
    {
        Http::fake([self::URL.'*' => Http::response(<<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <VOTABLE version="1.4" xmlns="http://www.ivoa.net/xml/VOTable/v1.3">
            <RESOURCE type="results">
            <INFO name="QUERY_STATUS" value="ERROR">
            ORA-00923: FROM keyword not found where expected
            </INFO>
            </RESOURCE>
            </VOTABLE>
            XML, 400, ['Content-Type' => 'application/xml'])]);

        try {
            $this->client()->query('select pl_name as rows from pscomppars');
            $this->fail('Expected an ExoplanetArchiveException.');
        } catch (ExoplanetArchiveException $exception) {
            $this->assertSame(
                'The NASA Exoplanet Archive returned HTTP 400: ORA-00923: FROM keyword not found where expected',
                $exception->getMessage(),
            );
        }

        Http::assertSentCount(1);
    }

    public function test_a_votable_error_with_status_200_is_an_error(): void
    {
        Http::fake([self::URL.'*' => Http::response(
            '<VOTABLE><RESOURCE><INFO name="QUERY_STATUS" value="ERROR">Table not found</INFO></RESOURCE></VOTABLE>',
        )]);

        $this->expectException(ExoplanetArchiveException::class);
        $this->expectExceptionMessage('rejected the query: Table not found');

        $this->client()->query('select ...');
    }

    public function test_server_errors_are_retried_until_success(): void
    {
        Http::fakeSequence(self::URL.'*')
            ->push('Service Unavailable', 503)
            ->push('Too Many Requests', 429)
            ->push("pl_name\n\"51 Peg b\"\n");

        $rows = $this->client()->query('select ...');

        $this->assertSame([['pl_name' => '51 Peg b']], $rows);
        Http::assertSentCount(3);
    }

    public function test_server_errors_fail_after_the_configured_retries(): void
    {
        Http::fake([self::URL.'*' => Http::response('Internal Server Error', 500)]);

        try {
            $this->client()->query('select ...');
            $this->fail('Expected an ExoplanetArchiveException.');
        } catch (ExoplanetArchiveException $exception) {
            $this->assertStringContainsString('HTTP 500', $exception->getMessage());
        }

        Http::assertSentCount(3);
    }

    public function test_connection_failures_are_retried_then_reported(): void
    {
        Http::fake([self::URL.'*' => Http::failedConnection('cURL error 28: timed out')]);

        try {
            $this->client()->query('select ...');
            $this->fail('Expected an ExoplanetArchiveException.');
        } catch (ExoplanetArchiveException $exception) {
            $this->assertStringContainsString('Could not connect', $exception->getMessage());
            $this->assertInstanceOf(ConnectionException::class, $exception->getPrevious());
        }

        Http::assertSentCount(3);
    }
}
