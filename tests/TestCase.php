<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests;

use InterNACHI\Modular\Support\ModularServiceProvider;
use Konanyhin\ModularCommands\ModularCommandsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ModularServiceProvider::class,
            ModularCommandsServiceProvider::class,
        ];
    }
}
