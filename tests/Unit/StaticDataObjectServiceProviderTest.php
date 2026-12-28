<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Unit;

use Illuminate\Foundation\Application;
use LaravelUtils\StaticDataObject\StaticDataObjectServiceProvider;
use LaravelUtils\StaticDataObject\Tests\TestCase;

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
}
