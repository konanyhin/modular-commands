<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;

class PlainVendorCommand extends Command
{
    protected $signature = 'vendor:greet {name}';

    protected $description = 'Greet someone';

    public function handle(): int
    {
        $module = $this->hasOption('module') ? $this->option('module') : null;
        $suffix = is_string($module) && $module !== '' ? " [{$module}]" : '';

        $this->line('Hello '.$this->argument('name').$suffix);

        return self::SUCCESS;
    }
}
