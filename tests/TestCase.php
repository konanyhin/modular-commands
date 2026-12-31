<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests;

use Illuminate\Filesystem\Filesystem;
use InterNACHI\Modular\Support\ModularServiceProvider;
use InterNACHI\Modular\Support\ModuleRegistry;
use Konanyhin\ModularCommands\ModularCommandsServiceProvider;
use Konanyhin\ModularCommands\Tests\Fixtures\FixtureCommandsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /** @var array<int, string> */
    protected array $createdPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->createdPaths = [];
    }

    protected function tearDown(): void
    {
        $files = new Filesystem;

        foreach ($this->createdPaths as $path) {
            if ($files->isDirectory($path)) {
                $files->deleteDirectory($path);
            } elseif ($files->exists($path)) {
                $files->delete($path);
            }
        }

        parent::tearDown();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ModularServiceProvider::class,
            FixtureCommandsServiceProvider::class,
            ModularCommandsServiceProvider::class,
        ];
    }

    protected function createTestModule(string $name = 'billing', string $namespace = 'Modules\\Billing\\'): string
    {
        $files = new Filesystem;
        $modulePath = $this->app->basePath('app-modules/'.$name);

        $files->ensureDirectoryExists($modulePath.'/src');
        $files->put($modulePath.'/composer.json', json_encode([
            'name' => 'modules/'.$name,
            'autoload' => [
                'psr-4' => [
                    $namespace => 'src/',
                ],
            ],
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        $this->createdPaths[] = $modulePath;
        $this->app->make(ModuleRegistry::class)->reload();

        return $modulePath;
    }

    protected function trackPathForCleanup(string $path): void
    {
        $this->createdPaths[] = $path;
    }
}
