<?php

namespace Tests\Feature;

use Tests\TestCase;

class WhichDatabaseTest extends TestCase
{
    public function test_tests_use_postgres_test_database(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('nourishr_test', config('database.connections.pgsql.database'));
    }
}
