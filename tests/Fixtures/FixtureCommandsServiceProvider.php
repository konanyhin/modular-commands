<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\AlreadyModularCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\ConflictingModuleOptionCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\FinalUncachedCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\FinalVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeBadgeCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeCardCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeDeskCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeFinalWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeGadgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeInjectedWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeLazyWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeParcelCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeProbeCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeStringablePathCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\MakeWidgetCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\PlainVendorCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\RawSymfonyCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\StubNextToClassCommand;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\UncachedCommand;

final class FixtureCommandsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([
            MakeWidgetCommand::class,
            MakeBadgeCommand::class,
            MakeCardCommand::class,
            MakeDeskCommand::class,
            MakeFinalWidgetCommand::class,
            MakeGadgetCommand::class,
            MakeLazyWidgetCommand::class,
            MakeParcelCommand::class,
            MakeProbeCommand::class,
            MakeStringablePathCommand::class,
            MakeInjectedWidgetCommand::class,
            PlainVendorCommand::class,
            FinalVendorCommand::class,
            ConflictingModuleOptionCommand::class,
            AlreadyModularCommand::class,
            RawSymfonyCommand::class,
            StubNextToClassCommand::class,
            UncachedCommand::class,
            FinalUncachedCommand::class,
        ]);
    }
}
