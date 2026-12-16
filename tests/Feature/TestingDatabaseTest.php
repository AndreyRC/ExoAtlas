<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TestingDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_suite_runs_against_the_postgresql_testing_database(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame(self::TESTING_DATABASE, DB::connection()->getDatabaseName());
    }

    public function test_migrations_run_on_the_testing_database(): void
    {
        $this->assertTrue(Schema::hasTable('migrations'));
        $this->assertTrue(Schema::hasTable('users'));
    }
}
