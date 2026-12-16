<?php

namespace App\Services\Nasa;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Throwable;

/**
 * Runs ADQL queries against the NASA Exoplanet Archive TAP service.
 *
 * The client only transports data: it returns the archive's rows as
 * associative arrays of strings, with empty values as null. Mapping the
 * rows to the domain model is the import service's job.
 */
class ExoplanetArchiveClient
{
    public function __construct(
        private readonly HttpFactory $http,
        #[Config('services.nasa_exoplanet_archive.url')]
        private readonly string $url,
        #[Config('services.nasa_exoplanet_archive.timeout')]
        private readonly int $timeout,
        #[Config('services.nasa_exoplanet_archive.connect_timeout')]
        private readonly int $connectTimeout,
        #[Config('services.nasa_exoplanet_archive.retries')]
        private readonly int $retries,
        #[Config('services.nasa_exoplanet_archive.retry_sleep_ms')]
        private readonly int $retrySleepMilliseconds,
    ) {}

    /**
     * Run a synchronous ADQL query and return its rows.
     *
     * Connection failures, rate limiting (429) and server errors (5xx) are
     * retried. Query errors (4xx) are not, because repeating them cannot help.
     *
     * @return list<array<string, string|null>>
     *
     * @throws ExoplanetArchiveException
     */
    public function query(string $adql): array
    {
        try {
            $response = $this->http
                ->timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)
                ->withUserAgent('ExoAtlas')
                ->accept('text/csv')
                ->retry(
                    $this->retries + 1,
                    $this->retrySleepMilliseconds,
                    fn (Throwable $exception): bool => self::isTransient($exception),
                    throw: false,
                )
                ->get($this->url, [
                    'query' => $adql,
                    'format' => 'csv',
                ]);
        } catch (ConnectionException $exception) {
            throw new ExoplanetArchiveException(
                'Could not connect to the NASA Exoplanet Archive: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        if ($response->failed()) {
            throw new ExoplanetArchiveException(sprintf(
                'The NASA Exoplanet Archive returned HTTP %d: %s',
                $response->status(),
                self::errorMessage($response),
            ));
        }

        if (self::isVoTable($response->body())) {
            throw new ExoplanetArchiveException(
                'The NASA Exoplanet Archive rejected the query: '.self::errorMessage($response),
            );
        }

        return self::parseCsv($response->body());
    }

    private static function isTransient(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        return $exception instanceof RequestException
            && ($exception->response->serverError() || $exception->response->status() === 429);
    }

    private static function isVoTable(string $body): bool
    {
        $start = ltrim(substr($body, 0, 200));

        return str_starts_with($start, '<?xml') || str_starts_with($start, '<VOTABLE');
    }

    /**
     * TAP reports errors as a VOTable with an INFO element named QUERY_STATUS.
     */
    private static function errorMessage(Response $response): string
    {
        $body = $response->body();

        if (preg_match('/<INFO[^>]*name="QUERY_STATUS"[^>]*>(.*?)<\/INFO>/s', $body, $matches) === 1) {
            return trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_XML1));
        }

        $text = trim(strip_tags($body));

        return $text === '' ? 'no error message' : mb_strimwidth($text, 0, 300, '…');
    }

    /**
     * @return list<array<string, string|null>>
     *
     * @throws ExoplanetArchiveException
     */
    private static function parseCsv(string $csv): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        try {
            $header = fgetcsv($stream, escape: '');

            if ($header === false || $header === [null]) {
                throw new ExoplanetArchiveException('The NASA Exoplanet Archive returned an empty response.');
            }

            $rows = [];
            $line = 1;

            while (($fields = fgetcsv($stream, escape: '')) !== false) {
                $line++;

                if ($fields === [null]) {
                    continue;
                }

                if (count($fields) !== count($header)) {
                    throw new ExoplanetArchiveException(sprintf(
                        'Malformed CSV from the NASA Exoplanet Archive: line %d has %d fields, expected %d.',
                        $line,
                        count($fields),
                        count($header),
                    ));
                }

                $rows[] = array_combine(
                    $header,
                    array_map(static fn (?string $value): ?string => $value === '' ? null : $value, $fields),
                );
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }
}
