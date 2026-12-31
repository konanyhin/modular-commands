<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;
use InterNACHI\Modular\Support\ModuleConfig;
use InterNACHI\Modularize\Modularize;

class AlreadyModularCommand extends Command
{
    use Modularize;

    protected $signature = 'vendor:already-modular';

    protected $description = 'Command already using Modularize';

    public function handle(): int
    {
        $module = $this->module();
        $this->line($module instanceof ModuleConfig ? $module->name : 'none');

        return self::SUCCESS;
    }
}
