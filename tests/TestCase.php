<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests rebuild the schema and must never run against real data.
        $database = DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against database [{$database}]; its name must end with \"_test\".");
        }
    }

    /**
     * PostgreSQL enum types are not dropped by a plain migrate:fresh.
     */
    protected bool $dropTypes = true;
}
