<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands;

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Events\ArtisanStarting;
use Illuminate\Contracts\Events\Dispatcher;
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

    }

    /**
     * ArtisanStarting fires after deferred providers are loaded and before any `Artisan::starting` callback runs,
     * so a callback added here runs last and sees every command.
     */
    public function boot(Dispatcher $events): void
    {
        $events->listen(ArtisanStarting::class, function (): void {
            Artisan::starting(function (Artisan $artisan): void {
                $this->app->make(CommandModularizer::class)->modularize($artisan);
            });
        });
    }
}
