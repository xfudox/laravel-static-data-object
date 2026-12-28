<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Compatibility;

use Illuminate\Foundation\Application;
use LaravelUtils\StaticDataObject\StaticDataObjectServiceProvider;
use LaravelUtils\StaticDataObject\Tests\TestCase;

final class LaravelCompatibilityTest extends TestCase
{
    /**
     * @var array<int, int>
     */
    private const SUPPORTED_LARAVEL_MAJOR_VERSIONS = [12, 13];

    public function test_service_provider_loads_on_supported_laravel_version(): void
    {
        $this->assertInstanceOf(Application::class, $this->app);

        $majorVersion = (int) explode('.', Application::VERSION)[0];

        $this->assertContains($majorVersion, self::SUPPORTED_LARAVEL_MAJOR_VERSIONS);
        $this->assertArrayHasKey(
            StaticDataObjectServiceProvider::class,
            $this->app->getLoadedProviders(),
        );
    }
}
