<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset the cache between tests: homepage/nav caches populated by
        // one test must not leak stale data into the next (RefreshDatabase
        // wipes the DB but not the in-process cache).
        Cache::flush();
    }
}
