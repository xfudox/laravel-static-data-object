<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests;

use LaravelUtils\StaticDataObject\StaticDataObjectServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  mixed  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            StaticDataObjectServiceProvider::class,
        ];
    }
}
