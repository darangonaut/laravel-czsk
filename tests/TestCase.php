<?php

declare(strict_types=1);

namespace Markuska\Czsk\Tests;

use Markuska\Czsk\CzskServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CzskServiceProvider::class,
        ];
    }
}
