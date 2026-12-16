<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database the test suite may run against.
     */
    public const TESTING_DATABASE = 'exoatlas_testing';

    /**
     * Create the application and refuse to continue against any database
     * other than the testing database.
     *
     * This runs before traits such as RefreshDatabase are set up, so a
     * misconfiguration stops the suite before any table is migrated or wiped.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($database !== self::TESTING_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against database "%s" (connection "%s"). Tests must use "%s". Check phpunit.xml.',
                $database,
                $connection,
                self::TESTING_DATABASE,
            ));
        }

        return $app;
    }

    /**
     * Feature tests assert server responses, not compiled frontend assets,
     * so they must not depend on `npm run build` having been run.
     *
     * Outgoing HTTP must be faked: the suite never calls the NASA archive.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }
}
