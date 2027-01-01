<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Commands;

use Illuminate\Console\Command;
use Konanyhin\ModularCommands\Concerns\ModularizeVendorCommand;

/**
 * Only generated wrappers use the trait, so PHPStan needs this class to analyse it.
 */
class AnalysedModularCommand extends Command
{
    use ModularizeVendorCommand;

    protected $name = 'vendor:analysed';
}
