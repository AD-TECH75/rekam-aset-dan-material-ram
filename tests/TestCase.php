<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException(
                'tes harus memakai SQLite in-memory agar database Neon tidak tersentuh. '
                . 'periksa DB_CONNECTION, DB_DATABASE, dan DB_URL di phpunit.xml.'
            );
        }
    }
}
