<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;

final class FinalVendorCommand extends Command
{
    protected $signature = 'vendor:final';

    protected $description = 'A final vendor command that cannot be subclassed';

    public function handle(): int
    {
        return self::SUCCESS;
    }
}
