<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        if (($_SERVER['DB_CONNECTION'] ?? null) !== 'sqlite'
            || ($_SERVER['DB_DATABASE'] ?? null) !== ':memory:') {
            throw new \RuntimeException('Tests must use in-memory SQLite; refusing to run against a development database.');
        }

        parent::setUp();
        $this->withoutVite();
    }
}
