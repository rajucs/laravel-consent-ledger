<?php

namespace Rajucs\ConsentLedger\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Testbench;
use Rajucs\ConsentLedger\ConsentServiceProvider;

abstract class TestCase extends Testbench
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [ConsentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
    }
}
