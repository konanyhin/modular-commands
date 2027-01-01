<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Konanyhin\ModularCommands\Tests\Fixtures\Commands\DeferredVendorCommand;

final class DeferredCommandsServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->commands([DeferredVendorCommand::class]);
    }

    /**
     * @return array<int, class-string>
     */
    public function provides(): array
    {
        return [DeferredVendorCommand::class];
    }
}
