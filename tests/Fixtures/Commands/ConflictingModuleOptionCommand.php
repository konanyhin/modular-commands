<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;

class ConflictingModuleOptionCommand extends Command
{
    protected $signature = 'vendor:conflict {--module= : Existing vendor module option}';

    protected $description = 'Command that already defines --module';

    public function handle(): int
    {
        return self::SUCCESS;
    }
}
