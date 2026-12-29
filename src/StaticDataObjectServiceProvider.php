<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject;

use Illuminate\Support\ServiceProvider;

final class StaticDataObjectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/static-data-object.php', 'static-data-object');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/static-data-object.php' => config_path('static-data-object.php'),
        ], 'static-data-object-config');
    }
}
