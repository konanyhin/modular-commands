<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;

class DeferredVendorCommand extends Command
{
    protected $signature = 'vendor:deferred';

    public function handle(): int
    {
        return self::SUCCESS;
    }
}
