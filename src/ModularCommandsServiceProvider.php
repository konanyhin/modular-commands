<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Illuminate\Console\Application as Artisan;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

final class ModularCommandsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModularCommandRegistry::class);

        $this->app->singleton(WrapperClassGenerator::class, fn (): WrapperClassGenerator => new WrapperClassGenerator(
            files: $this->app->make(Filesystem::class),
            cacheDirectory: $this->app->storagePath('framework/cache/modular-commands'),
        ));

        $this->app->singleton(CommandModularizer::class);

        $this->app->booted(function (): void {
            Artisan::starting(function (Artisan $artisan): void {
                $this->app->make(CommandModularizer::class)->modularize($artisan);
            });
        });
    }
}
