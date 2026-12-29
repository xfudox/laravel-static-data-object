<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Unit;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use LaravelUtils\StaticDataObject\StaticDataObjectServiceProvider;
use LaravelUtils\StaticDataObject\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(StaticDataObjectServiceProvider::class)]
final class StaticDataObjectServiceProviderTest extends TestCase
{
    public function test_service_provider_is_registered(): void
    {
        $this->assertInstanceOf(Application::class, $this->app);
        $this->assertArrayHasKey(
            StaticDataObjectServiceProvider::class,
            $this->app->getLoadedProviders(),
        );
    }

    public function test_config_is_merged_with_the_default_path(): void
    {
        $this->assertSame(base_path('static-data'), config('static-data-object.path'));
    }

    public function test_config_is_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(
            StaticDataObjectServiceProvider::class,
            'static-data-object-config',
        );

        $this->assertContains(config_path('static-data-object.php'), $paths);
    }

    public function test_config_path_can_be_overridden_by_environment(): void
    {
        putenv('STATIC_DATA_OBJECT_PATH=/custom/static-data');

        try {
            /** @var array{path: string} $config */
            $config = require __DIR__.'/../../config/static-data-object.php';
        } finally {
            putenv('STATIC_DATA_OBJECT_PATH');
        }

        $this->assertSame('/custom/static-data', $config['path']);
    }
}
