<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    public function test_application_uses_testing_environment(): void
    {
        $this->assertSame(
            'testing',
            app()->environment()
        );
    }

    public function test_default_database_connection_is_sqlite(): void
    {
        $this->assertSame(
            'sqlite',
            config('database.default')
        );
    }

    public function test_sqlite_database_is_in_memory(): void
    {
        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );
    }

    public function test_actual_database_connection_is_isolated(): void
    {
        $this->assertSame(
            'sqlite',
            config('database.default')
        );

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $connection = DB::connection();

        $this->assertSame(
            'sqlite',
            $connection->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            $connection->getDatabaseName()
        );

        $this->assertSame(
            'sqlite',
            $connection->getPdo()->getAttribute(
                \PDO::ATTR_DRIVER_NAME
            )
        );

        $databases = $connection->select(
            'PRAGMA database_list'
        );

        $main = collect($databases)
            ->firstWhere('name', 'main');

        $this->assertNotNull($main);

        $this->assertSame('', $main->file);
    }

    public function test_session_uses_array_driver(): void
    {
        $this->assertSame(
            'array',
            config('session.driver')
        );
    }

    public function test_cache_uses_array_store(): void
    {
        $this->assertSame(
            'array',
            config('cache.default')
        );
    }
}